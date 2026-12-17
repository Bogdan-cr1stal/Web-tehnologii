<?php

define("SITE_NAME", "KidSpace");
define("BASE_URL", "/KidSpace");

date_default_timezone_set("Europe/Kyiv");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}