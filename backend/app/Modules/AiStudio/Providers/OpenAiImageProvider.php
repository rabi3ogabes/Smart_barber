<?php

namespace App\Modules\AiStudio\Providers;

use App\Core\Contracts\AiImageProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Hairstyle try-on through OpenAI's image edit endpoint (default real adapter, pending spec-review
 * Q13 — ADR-014). Off unless AI_IMAGE_PROVIDER=openai and OPENAI_API_KEY are set; the key lives only
 * on the server. Called only from GenerateHairstyleJob (rule 9). Must be checked against the
 * provider's sandbox, terms and data-processing terms before go-live.
 */
final class OpenAiImageProvider implements AiImageProvider
{
    public function __construct(private readonly string $apiKey, private readonly string $model, private readonly int $costUnits) {}

    public function name(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function generateHairstyle(string $originalImage, array $params): array
    {
        $response = Http::withToken($this->apiKey)
            ->timeout(90)
            ->attach('image', $originalImage, 'photo.jpg', ['Content-Type' => 'image/jpeg'])
            ->post('https://api.openai.com/v1/images/edits', [
                'model' => $this->model,
                'prompt' => self::prompt($params),
                'size' => '1024x1024',
                'n' => 1,
            ]);
        if (! $response->successful()) {
            throw new RuntimeException('Image provider error '.$response->status());
        }
        $b64 = $response->json('data.0.b64_json');
        $image = is_string($b64) ? base64_decode($b64, true) : false;
        if ($image === false || $image === '') {
            throw new RuntimeException('Image provider returned no image');
        }

        return ['image' => $image, 'mime' => 'image/png', 'cost_units' => $this->costUnits];
    }

    /**
     * Only the hairstyle changes: same person, face, skin tone, expression and background.
     *
     * @param  array<string, string>  $params
     */
    public static function prompt(array $params): string
    {
        $parts = array_filter([
            isset($params['hairstyle']) ? 'haircut: '.$params['hairstyle'] : null,
            isset($params['fade']) ? 'fade: '.$params['fade'] : null,
            isset($params['length']) ? 'length on top: '.$params['length'] : null,
            isset($params['beard']) ? 'beard: '.$params['beard'] : null,
            isset($params['colour']) ? 'hair colour: '.$params['colour'] : null,
        ]);

        return 'Photorealistic barbershop preview. Keep the same person exactly: identical face, skin tone, '
            .'expression, head pose, clothing, lighting and background. Change only the hair and beard to: '
            .implode('; ', $parts).'. Natural, realistic result, no text, no watermark.';
    }
}
