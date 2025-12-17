<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use PHPUnit\Runner\AfterLastTestHook;
use PHPUnit\Runner\BeforeFirstTestHook;
use Symfony\Component\Filesystem\Filesystem;

class ClearCacheTestListener implements BeforeFirstTestHook, AfterLastTestHook
{
    public const TEST_CACHE_DIR_PATH = __DIR__ . '/../../var/cache/test';

    private Filesystem $fileSystem;

    public function __construct(?Filesystem $fileSystem = null)
    {
        $this->fileSystem = $fileSystem ?? new Filesystem();
    }

    public function executeAfterLastTest(): void
    {
        $this->fileSystem->remove(self::TEST_CACHE_DIR_PATH);
    }

    public function executeBeforeFirstTest(): void
    {
        $this->fileSystem->remove(self::TEST_CACHE_DIR_PATH);
    }
}
