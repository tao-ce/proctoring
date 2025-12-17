<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model;

class ProctorActionMetadata
{
    private string $proctorId;
    private string $proctorName;
    private string $ip;
    private string $userAgent;

    public function __construct()
    {
        $this->proctorId = '';
        $this->proctorName = '';
        $this->ip = '0.0.0.0';
        $this->userAgent = '';
    }

    public function getProctorId(): string
    {
        return $this->proctorId;
    }

    public function setProctorId(string $proctorId): ProctorActionMetadata
    {
        $this->proctorId = $proctorId;

        return $this;
    }

    public function getProctorName(): string
    {
        return $this->proctorName;
    }

    public function setProctorName(string $proctorName): ProctorActionMetadata
    {
        $this->proctorName = $proctorName;

        return $this;
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function setIp(string $ip): ProctorActionMetadata
    {
        $this->ip = $ip;

        return $this;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    public function setUserAgent(string $userAgent): ProctorActionMetadata
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function normalize(): array
    {
        return [
            'proctor_id' => $this->proctorId,
            'proctor_name' => $this->proctorName,
            'ip' => $this->ip,
            'user_agent' => $this->userAgent,
        ];
    }
}
