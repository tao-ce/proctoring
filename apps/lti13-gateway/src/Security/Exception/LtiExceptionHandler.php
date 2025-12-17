<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Exception;

use App\Contracts\LogIdentifierAwareInterface;
use App\Contracts\LtiToolTranslatableMessageExceptionHandlerInterface;
use App\Exception\InvalidContextIdException;
use App\Exception\InvalidCustomClaimException;
use App\Exception\InvalidNrpsCallException;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Security\Jwt\Parser\Parser;
use OAT\Library\Lti1p3Core\Security\Jwt\Parser\ParserInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use ErrorException;
use Throwable;

class LtiExceptionHandler implements LtiToolTranslatableMessageExceptionHandlerInterface, LogIdentifierAwareInterface
{
    public const ERROR_UNKNOWN_PREFIX = '[UNKNOWN]';
    public const ERROR_RECOVERABLE_PREFIX = '[RECOVERABLE]';
    public const ERROR_IRRECOVERABLE_PREFIX = '[IRRECOVERABLE]';
    public const LTI_ERROR_MESSAGE_DEFAULT = 'lti.error.default';
    public const ERROR_TITLE_DEFAULT = 'frontend.error.title';
    public const FRONTEND_ERROR_PAGE = '/error';

    private string $frontendUrl;

    private ParserInterface $parser;

    private TranslatorInterface $translator;

    private string $logIdentifier = '';

    public function __construct(string $frontendUrl, TranslatorInterface $translator, ?ParserInterface $parser = null)
    {
        $this->frontendUrl = $frontendUrl;
        $this->translator = $translator;
        $this->parser = $parser ?? new Parser();
    }

    public function handle(Throwable $exception, Request $request): Response
    {
        $returnUrl = $this->frontendUrl . self::FRONTEND_ERROR_PAGE;
        $locale = 'en';

        try {
            $authorizationParts = explode(' ', $request->headers->get('authorization', ''));
            $tokenString = (string)$request->get('id_token', '') ?: $authorizationParts[1] ?? '';
            $payload = new LtiMessagePayload($this->parser->parse($tokenString));
            $launchPresentationClaim = $payload->getLaunchPresentation();
            $isLaunchPresentation = null !== $launchPresentationClaim;
            if (null !== $launchPresentationClaim) {
                $locale = $launchPresentationClaim->getLocale() ?? $locale;
            }
        } catch (LtiExceptionInterface) {
            // keep it silent
        }

        $redirectUrl = sprintf(
            '%s%slti_errormsg=%s&lti_errorlog=%s',
            $returnUrl,
            strpos($returnUrl, '?') ? '&' : '?',
            urlencode($this->getTranslatedText($this->getCommonErrorMessage($exception), $locale)),
            urlencode($this->getErrorLogMessage($exception, $payload ?? null)),
        );

        if (!$isLaunchPresentation) {
            $redirectUrl = sprintf(
                '%s&lti_errortitle=%s',
                $redirectUrl,
                urlencode($this->getTranslatedText(self::ERROR_TITLE_DEFAULT, $locale)),
            );
        }

        return new RedirectResponse($redirectUrl);
    }

    public function getLogIdentifier(): string
    {
        return $this->logIdentifier;
    }

    public function setLogIdentifier(string $id): self
    {
        $this->logIdentifier = $id;

        return $this;
    }

    public function getTranslatedText(string $text, string $locale = 'en'): string
    {
        return $this->translator->trans($text, [], null, $locale);
    }

    private function getErrorLogMessage(Throwable $exception, ?LtiMessagePayload $payload): string
    {
        $result = $this->getErrorLogPrefix($exception);

        $result .= ' Log ID: ' . $this->getLogIdentifier();

        $result .= ' | Error Message: ' . $this->getTranslatedText($exception->getMessage());

        if ($payload) {
            $result .= ' | ' . $this->getContextIdPart($payload) . ' | ';
            $result .= $this->getProctorIdPart($payload);
        }

        return $result;
    }

    /**
     * Returns user-friendly error message.
     */
    private function getCommonErrorMessage(Throwable $exception): string
    {
        if (
            $exception instanceof InvalidNrpsCallException
            || $exception instanceof InvalidContextIdException
            || $exception instanceof InvalidCustomClaimException
        ) {
            return $exception->getMessage();
        }

        return self::LTI_ERROR_MESSAGE_DEFAULT;
    }

    private function getErrorLogPrefix(Throwable $exception): string
    {
        if ($exception instanceof InvalidNrpsCallException) {
            return self::ERROR_RECOVERABLE_PREFIX;
        }

        if (
            $exception instanceof LtiExceptionInterface
            || $exception instanceof ErrorException
            || $exception instanceof UnauthorizedHttpException
            || $exception instanceof InvalidContextIdException
            || $exception instanceof InvalidCustomClaimException
        ) {
            return self::ERROR_IRRECOVERABLE_PREFIX;
        }

        return self::ERROR_UNKNOWN_PREFIX;
    }

    private function getContextIdPart(LtiMessagePayload $payload): string
    {
        $context = $payload->getContext();

        if (null === $context) {
            return ' Context ID: undefined';
        }

        return ' Context ID: ' . $context->getIdentifier();
    }

    private function getProctorIdPart(LtiMessagePayload $payload): string
    {
        $userIdentity = $payload->getUserIdentity();

        if (null === $userIdentity) {
            return ' User ID: undefined';
        }

        return ' User ID: ' . $userIdentity->getIdentifier();
    }
}
