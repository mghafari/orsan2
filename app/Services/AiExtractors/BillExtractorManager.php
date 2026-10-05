<?php

namespace App\Services\AiExtractors;

use App\Contracts\BillExtractorInterface;
use Illuminate\Support\Manager;

class BillExtractorManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('bill_extractor.default', 'gemini');
    }

    public function createGeminiDriver(): BillExtractorInterface
    {
        return new GeminiExtractor($this->config->get('bill_extractor.drivers.gemini', []));
    }

    public function createOpenaiDriver(): BillExtractorInterface
    {
        return new OpenAiExtractor($this->config->get('bill_extractor.drivers.openai', []));
    }
    public function createOpenrouterDriver(): BillExtractorInterface
    {
        return new OpenRouterExtractor($this->config->get('bill_extractor.drivers.openrouter', []));
    }
}
