// ASSIGNMENT-3  FA23-BDS-057 : GitHub push -> deploy TaskPad (Docker) -> Selenium tests in a container -> e-mail the committer
pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
        timeout(time: 20, unit: 'MINUTES')
    }

    // GitHub webhook: http://<EC2-IP>:8080/github-webhook/
    triggers { githubPush() }

    environment {
        STUDENT_ID = 'FA23-BDS-057'
        TEST_REPO  = 'https://github.com/Hashim-Nabi/TaskPad-Selenium-Tests.git'
        APP_URL    = 'http://16.16.10.42:8000'
        PROJECT    = 'taskpad'
    }

    stages {
        stage('Checkout application') {
            steps {
                checkout scm
                script {
                    env.GIT_COMMIT_ID = sh(script: 'git rev-parse HEAD', returnStdout: true).trim()
                    // the recipient is taken from the commit itself - nothing is hard-coded
                    env.AUTHOR_EMAIL  = sh(script: 'git log -1 --format=%ae', returnStdout: true).trim()
                    env.AUTHOR_NAME   = sh(script: 'git log -1 --format=%an', returnStdout: true).trim()
                    echo "Commit ${env.GIT_COMMIT_ID} by ${env.AUTHOR_NAME} <${env.AUTHOR_EMAIL}>"
                }
            }
        }

        stage('Fetch test code') {
            steps {
                dir('selenium-tests') {
                    git url: env.TEST_REPO, branch: 'main'
                }
            }
        }

        stage('Deploy (docker compose)') {
            steps {
                sh '''
                    docker compose -p $PROJECT up -d --build
                    for i in $(seq 1 60); do
                        if curl -fs http://localhost:8000/health.php | grep -q '"db":"up"'; then
                            echo "TaskPad is up:"; curl -s http://localhost:8000/health.php; echo; exit 0
                        fi
                        sleep 3
                    done
                    echo "Deployment did not become healthy"; docker compose -p $PROJECT logs --tail=40; exit 1
                '''
            }
        }

        stage('Selenium tests (container)') {
            steps {
                catchError(buildResult: 'UNSTABLE', stageResult: 'FAILURE') {
                    sh '''
                        rm -rf results && mkdir -p results
                        docker build -t taskpad-tests ./selenium-tests
                        docker run --rm --shm-size=1g \
                            --network ${PROJECT}_default \
                            -e BASE_URL=http://web \
                            -v "$PWD/results:/results" \
                            taskpad-tests
                    '''
                }
            }
        }
    }

    post {
        always {
            sh 'chmod -R a+rwX results 2>/dev/null || true'
            junit allowEmptyResults: true, testResults: 'results/results.xml'
            script {
                env.STATUS = currentBuild.currentResult
                try {
                    withCredentials([usernamePassword(credentialsId: 'gmail-smtp',
                                                      usernameVariable: 'SMTP_USER',
                                                      passwordVariable: 'SMTP_PASS')]) {
                        sh 'python3 scripts/notify.py'
                    }
                } catch (err) {
                    echo "E-mail step failed: ${err}"
                }
            }
            sh 'docker image prune -f >/dev/null 2>&1 || true'
        }
    }
}
