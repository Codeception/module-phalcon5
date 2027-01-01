<?php

// An application that stays the same for all tests, with its database connection
return $GLOBALS['sharedApplication'] ??= require __DIR__ . '/bootstrap.php';
