<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

class ProctorUser implements JsonSerializable
{
    private ?string $id = null;
    private ?string $name = null;
    private ?string $givenName = null;
    private ?string $familyName = null;
    private ?string $middleName = null;
    private ?string $email = null;
    private ?string $picture = null;
    private ?string $locale = null;

    public function setId(?string $id): ProctorUser
    {
        $this->id = $id;

        return $this;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setName(?string $name): ProctorUser
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setGivenName(?string $givenName): ProctorUser
    {
        $this->givenName = $givenName;

        return $this;
    }

    public function setFamilyName(?string $familyName): ProctorUser
    {
        $this->familyName = $familyName;

        return $this;
    }

    public function setMiddleName(?string $middleName): ProctorUser
    {
        $this->middleName = $middleName;

        return $this;
    }

    public function setEmail(?string $email): ProctorUser
    {
        $this->email = $email;

        return $this;
    }

    public function setPicture(?string $picture): ProctorUser
    {
        $this->picture = $picture;

        return $this;
    }

    public function setLocale(?string $locale): ProctorUser
    {
        $this->locale = $locale;

        return $this;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'given_name' => $this->givenName,
            'family_name' => $this->familyName,
            'middle_name' => $this->middleName,
            'email' => $this->email,
            'picture' => $this->picture,
            'locale' => $this->locale,
        ];
    }
}
