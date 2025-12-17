<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\ProctorUser;
use PHPUnit\Framework\TestCase;

class ProctorUserTest extends TestCase
{
    private ProctorUser $subject;

    protected function setUp(): void
    {
        $this->subject = new ProctorUser();
    }

    public function testSetters(): void
    {
        $this->assertSame($this->subject, $this->subject->setId('id'));
        $this->assertSame($this->subject, $this->subject->setName('name'));
        $this->assertSame($this->subject, $this->subject->setGivenName('givenName'));
        $this->assertSame($this->subject, $this->subject->setFamilyName('familyName'));
        $this->assertSame($this->subject, $this->subject->setMiddleName('middleName'));
        $this->assertSame($this->subject, $this->subject->setEmail('email'));
        $this->assertSame($this->subject, $this->subject->setPicture('picture'));
        $this->assertSame($this->subject, $this->subject->setLocale('locale'));
    }

    public function testJsonSerialize(): void
    {
        $this->subject
            ->setId('id')
            ->setName('name')
            ->setGivenName('givenName')
            ->setFamilyName('familyName')
            ->setMiddleName('middleName')
            ->setEmail('email')
            ->setPicture('picture')
            ->setLocale('locale');

        $this->assertSame(
            [
                'id' => 'id',
                'name' => 'name',
                'given_name' => 'givenName',
                'family_name' => 'familyName',
                'middle_name' => 'middleName',
                'email' => 'email',
                'picture' => 'picture',
                'locale' => 'locale',
            ],
            $this->subject->jsonSerialize(),
        );
    }
}
