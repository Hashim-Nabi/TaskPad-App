#!/usr/bin/env python3
"""Post-build e-mail with the Selenium results (standard library only).

Recipient = e-mail address of the author of the commit that triggered the build (AUTHOR_EMAIL, read
from `git log` by the Jenkinsfile).  Nothing is hard-coded.  Sender = SMTP_USER (Jenkins credential).
"""
import os
import smtplib
import sys
import time
import xml.etree.ElementTree as ET
from email.message import EmailMessage

REG = "FA23-BDS-057"
USER = os.environ["SMTP_USER"]
PASSWORD = os.environ["SMTP_PASS"].replace(" ", "")
HOST = os.environ.get("SMTP_HOST", "smtp.gmail.com")
AUTHOR = os.environ.get("AUTHOR_EMAIL", "").strip()
# a GitHub 'noreply' or empty address cannot receive mail -> fall back to the sender mailbox so nothing is lost
TO = AUTHOR if ("@" in AUTHOR and "noreply" not in AUTHOR) else USER


def read_results(path="results/results.xml"):
    rows, totals = [], dict(tests=0, failures=0, errors=0, skipped=0, time=0.0)
    try:
        root = ET.parse(path).getroot()
    except Exception as exc:  # noqa: BLE001
        return rows, totals, f"no test report found ({exc})"
    for case in root.iter("testcase"):
        status = "PASS"
        detail = ""
        for tag, label in (("failure", "FAIL"), ("error", "ERROR"), ("skipped", "SKIP")):
            node = case.find(tag)
            if node is not None:
                status, detail = label, (node.get("message") or "")[:160]
        rows.append((case.get("name"), status, float(case.get("time", 0)), detail))
    totals["tests"] = len(rows)
    totals["failures"] = sum(r[1] in ("FAIL", "ERROR") for r in rows)
    totals["skipped"] = sum(r[1] == "SKIP" for r in rows)
    totals["time"] = sum(r[2] for r in rows)
    return rows, totals, ""


def build_message():
    rows, t, problem = read_results()
    passed = t["tests"] - t["failures"] - t["skipped"]
    status = os.environ.get("STATUS", "UNKNOWN")
    msg = EmailMessage()
    msg["From"] = USER
    msg["To"] = TO
    msg["Subject"] = (f"[ASSIGNMENT-3] {REG} - Build #{os.environ.get('BUILD_NUMBER', '?')} {status} "
                      f"({passed}/{t['tests']} tests passed)")
    lines = [
        f"Student Reg No : {REG}",
        f"Job / build    : {os.environ.get('JOB_NAME', '-')} #{os.environ.get('BUILD_NUMBER', '?')}",
        f"Pipeline result: {status}",
        f"Commit         : {os.environ.get('GIT_COMMIT_ID', 'unknown')}",
        f"Pushed by      : {os.environ.get('AUTHOR_NAME', '?')} <{AUTHOR}>",
        f"Deployment     : {os.environ.get('APP_URL', '-')}",
        f"Build URL      : {os.environ.get('BUILD_URL', '-')}",
        "",
        f"Selenium results: {t['tests']} run, {passed} passed, {t['failures']} failed, "
        f"{t['skipped']} skipped, {t['time']:.1f}s",
    ]
    if problem:
        lines.append(problem)
    lines.append("")
    for name, st, secs, detail in rows:
        lines.append(f"  [{st:5}] {name}  ({secs:.1f}s)" + (f"  -> {detail}" if detail else ""))
    if TO != AUTHOR:
        lines += ["", f"(commit author address '{AUTHOR}' is not deliverable; sent to the sender mailbox)"]
    msg.set_content("\n".join(lines) + "\n")
    return msg


def send(msg):
    last = None
    for attempt in range(1, 4):
        try:
            if attempt == 3:
                with smtplib.SMTP_SSL(HOST, 465, timeout=30) as s:
                    s.login(USER, PASSWORD)
                    s.send_message(msg)
            else:
                with smtplib.SMTP(HOST, 587, timeout=30) as s:
                    s.starttls()
                    s.login(USER, PASSWORD)
                    s.send_message(msg)
            print(f"mail sent from {USER} to {TO}")
            return 0
        except Exception as exc:  # noqa: BLE001
            last = exc
            print(f"attempt {attempt} failed: {exc}", file=sys.stderr)
            time.sleep(3)
    print(f"could not send mail: {last}", file=sys.stderr)
    return 1


if __name__ == "__main__":
    sys.exit(send(build_message()))
