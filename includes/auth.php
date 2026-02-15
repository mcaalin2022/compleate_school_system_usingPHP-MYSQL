<?php
// includes/auth.php
session_start();

function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit();
    }
}

function checkAdmin()
{
    checkLogin();
    if ($_SESSION['role'] !== 'admin') {
        // Redirect to their respective dashboard if they try to access admin
        if ($_SESSION['role'] == 'teacher')
            header("Location: ../teacher/dashboard.php");
        else if ($_SESSION['role'] == 'student')
            header("Location: ../student/dashboard.php");
        else {
            header("Location: ../login.php");
            exit(); // Ensure script stops
        }
    }
}

function checkTeacher()
{
    checkLogin();
    if ($_SESSION['role'] !== 'teacher') {
        header("Location: ../login.php"); // Or unauthorized page
        exit();
    }
}

function checkStudent()
{
    checkLogin();
    if ($_SESSION['role'] !== 'student') {
        header("Location: ../login.php"); // Or unauthorized page
        exit();
    }
}
?>