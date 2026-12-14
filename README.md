# TaskPad (CSC418 Assignment 3) - FA23-BDS-057
PHP + MySQL task manager, deployed with Docker Compose by a Jenkins pipeline.
Push -> GitHub webhook -> Jenkins: checkout -> fetch Selenium repo -> `docker compose up` -> Selenium tests in a container -> e-mail to the commit author.
Selenium tests live in https://github.com/Hashim-Nabi/TaskPad-Selenium-Tests
