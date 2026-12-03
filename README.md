# PHP coding test

Simple php test to create and display employee profile

## Follow these steps
1. Fork this repository into your GitHub account (You can create a GitHub account if you don't have one)
2. Clone the repository from your repository
3. Checkout main branch
4. Commit your changes with the code for below question
5. Upload screen interface as image
6. Add ```MYwavePSSD``` as collaborators

## Task
1. Create a form to add new employee

    ```
    Employee Name
    Gender
    Martial Status
    Phone No.
    Email
    Address
    Date of birth
    Nationality
    Hire Date
    Department
    ```
    - You can add any other field that is relevant.
    - Add validation to the input for both frontend and backend
    - Implement REST API to pass data
    - After validation, if form is valid, save into json or csv

2. Show all employee profile pulled from json or csv in a new screen

## Language
- Frontend
    - Normal HTML5 and css or REACT 

- Backend
    - Normal PHP or LARAVEL

## BONUS POINT

- Clean code and good practise
- Good UI UX


---

## Solution

Plain PHP 8.1+ backend (REST API, JSON file storage) + HTML5/CSS/vanilla JS frontend. No dependencies.

```
public/              web root
  index.html         add-employee form (HTML5 + JS validation)
  employees.html     all employee profiles, with search
  api/employees.php  REST API: GET (list), POST (create, 201 / 422 with field errors)
src/
  EmployeeValidator.php   backend validation rules
  EmployeeRepository.php  JSON file storage (file-locked)
data/employees.json  created on first save (git-ignored, outside web root)
tests/validator_test.php
```

### Run

```
php -S localhost:8000 -t public
```

Open http://localhost:8000

### Test

```
php -d zend.assertions=1 tests/validator_test.php
php -d zend.assertions=1 tests/repository_test.php
```

### Screenshots

Add employee form:
![Form](screenshots/form.png)

Frontend validation:
![Validation](screenshots/form-validation.png)

All employee profiles:
![Employees](screenshots/employees.png)
