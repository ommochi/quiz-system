<?php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!defined('SITE_URL')) {
    define('SITE_URL', 'http://localhost/quiz_system/');
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', "OMMI's QUIZ");  // Changed to OMMI's QUIZ
}

if (!defined('MAX_QUESTIONS_PER_QUIZ')) {
    define('MAX_QUESTIONS_PER_QUIZ', 10);
}

if (!defined('QUIZ_TIME_LIMIT')) {
    define('QUIZ_TIME_LIMIT', 1800);
}

if (!defined('PASSING_PERCENTAGE')) {
    define('PASSING_PERCENTAGE', 40);
}

if (!defined('ITEMS_PER_PAGE')) {
    define('ITEMS_PER_PAGE', 10);
}

if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}
?>