<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Stubs;

use OAT\Bundle\DocumentManagerBundle\Driver\ArrayDocumentDriver;

class DocumentDriverStub extends ArrayDocumentDriver
{
    private static $driverName = '';

    public function __construct($driverName = '')
    {
        self::$driverName = $driverName;
    }

    public static function getName(): string
    {
        return !empty(self::$driverName) ? self::$driverName : parent::getName();
    }
}
