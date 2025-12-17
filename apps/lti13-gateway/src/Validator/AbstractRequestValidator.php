<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\Exception\RuntimeException;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use InvalidArgumentException;

abstract class AbstractRequestValidator
{
    private ValidatorInterface $validator;

    private array $validatedData;

    private bool $wasValidated = false;

    protected Request $request;

    public function __construct(ValidatorInterface $validator, RequestStack $request)
    {
        $this->validator = $validator;
        $request = $request->getCurrentRequest();

        if (null === $request) {
            throw new RuntimeException('Could not get the request.');
        }

        $this->request = $request;
        $this->validatedData = [];
    }

    public function validate(): void
    {
        $requestData = $this->getRequestData();

        $violations = $this->validator->validate($requestData, $this->getRequestValidationConstraint());

        if ($violations->count()) {
            $messages = [];
            /** @var ConstraintViolationInterface $violation */
            foreach ($violations as $violation) {
                $messages[] = sprintf('%s: %s', $violation->getPropertyPath(), (string)$violation->getMessage());
            }

            throw new InvalidArgumentException(implode(', ', $messages));
        }

        $this->validatedData = $requestData;
        $this->wasValidated = true;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getValidatedRequestParameters(): array
    {
        if (false === $this->wasValidated) {
            $this->validate();
        }

        return $this->validatedData;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getValidatedRequestParameter(string $parameterName, mixed $defaultValue = null): mixed
    {
        return $this->getValidatedRequestParameters()[$parameterName] ?? $defaultValue;
    }

    abstract protected function getRequestData(): array;

    abstract protected function getRequestValidationConstraint(): Constraint;
}
