<?php

class Database
{
    private static $connection = null;

    public static function connect()
    {
        if (self::$connection === null) {

            self::$connection = new mysqli(
                "localhost",
                "root",
                "",
                "orginal-mokamel"
            );

            if (self::$connection->connect_error) {
                die("Database Connection Failed : " . self::$connection->connect_error);
            }

            self::$connection->set_charset("utf8mb4");
        }

        return self::$connection;
    }
}