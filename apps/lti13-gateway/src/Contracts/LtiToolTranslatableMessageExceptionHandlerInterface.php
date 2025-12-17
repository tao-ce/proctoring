<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Contracts;

use OAT\Bundle\Lti1p3Bundle\Security\Exception\LtiToolMessageExceptionHandlerInterface;

interface LtiToolTranslatableMessageExceptionHandlerInterface extends LtiToolMessageExceptionHandlerInterface
{
    public function getTranslatedText(string $text, string $locale = 'en'): string;
}
