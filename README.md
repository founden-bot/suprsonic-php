# Suprsonic PHP & Laravel SDK (`suprsonic/suprsonic`)

Zero-dependency PHP 8.1+ and Laravel SDK for [Suprsonic](https://suprsonic.ai/docs/api): one API key for Google SERP search ($3/1k), JS/anti-bot web scraping to Markdown ($1-$5/1k), website screenshots ($15/1k), email verification ($6/1k), B2B company enrichment ($10/1k), tech stack intel ($2/1k), deep research, audio/video transcription, AI speech synthesis, and cloud video downloads.

- **25 free credits on signup (no card):** [suprsonic.ai/get-api-key](https://suprsonic.ai/get-api-key?utm_source=packagist&utm_medium=readme)
- **Pay as you go:** $9 Starter Pack (500 credits, valid for 12 months), $0 charged on failed calls.
- **Zero runtime dependencies:** Requires only PHP 8.1+, `ext-curl`, and `ext-json`.

## Install

```bash
composer require suprsonic/suprsonic
```

## Quick Start

```php
<?php

use Suprsonic\SuprsonicClient;

$suprsonic = new SuprsonicClient(getenv('SUPRSONIC_API_KEY'));

$markdown = $suprsonic->scrape('https://example.com');
$serp     = $suprsonic->search('best laravel hosting');
$shot     = $suprsonic->screenshot('https://example.com', ['full_page' => true]);
$email    = $suprsonic->verifyEmail('hello@stripe.com');
$company  = $suprsonic->enrichCompany('stripe.com');
$stack    = $suprsonic->siteIntel('stripe.com', 'tech-stack');
$audio    = $suprsonic->transcribe('https://example.com/podcast.mp3');
$video    = $suprsonic->downloadVideo('https://www.youtube.com/watch?v=aqz-KE-bpKQ');
```

## Laravel

`Suprsonic\Laravel\SuprsonicServiceProvider` is auto-discovered via `composer.json`. Set `SUPRSONIC_API_KEY` in `.env` and inject `Suprsonic\SuprsonicClient` into any controller, job, or command.
