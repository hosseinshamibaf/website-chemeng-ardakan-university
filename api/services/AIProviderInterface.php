<?php

declare(strict_types=1);

/**
 * KIMIA AI
 * AI Provider Interface
 */

interface AIProviderInterface
{
    /**
     * Generate an AI response from conversation messages.
     *
     * @param array $messages
     * @return string
     */
    public function generate(array $messages): string;
}
