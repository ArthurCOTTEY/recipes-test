<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Data\ImageRequest;
use App\Services\Ai\Data\ImageResult;
use App\Services\Ai\Data\StructuredRequest;
use App\Services\Ai\Data\StructuredResult;
use RuntimeException;

/**
 * Deterministic provider for local development, tests and CI: no network,
 * no cost. Text answers come from the task's own fake output.
 */
class FakeAiProvider implements AiProvider
{
    public function name(): string
    {
        return 'fake';
    }

    public function unavailableReason(): ?string
    {
        return null;
    }

    public function textModel(): string
    {
        return 'fake-text';
    }

    public function imageModel(): string
    {
        return 'fake-image';
    }

    public function structured(StructuredRequest $request): StructuredResult
    {
        return new StructuredResult(
            data: $request->fakeOutput,
            model: $this->textModel(),
            inputTokens: (int) ceil(mb_strlen($request->instructions.$request->input) / 4),
            outputTokens: (int) ceil(mb_strlen((string) json_encode($request->fakeOutput)) / 4),
        );
    }

    /**
     * A warm gradient whose colours derive from the prompt.
     */
    public function image(ImageRequest $request): ImageResult
    {
        [$width, $height] = array_map('intval', explode('x', $request->size)) + [1 => 1024];
        $width = max(600, $width);
        $height = max(400, $height);
        $seed = crc32($request->prompt);

        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new RuntimeException('GD could not allocate the fake image.');
        }

        $from = [200 + $seed % 50, 80 + $seed % 60, 40];
        $to = [230, 180 + $seed % 50, 60 + $seed % 80];

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $color = imagecolorallocate(
                $image,
                $this->channel($from[0] + ($to[0] - $from[0]) * $ratio),
                $this->channel($from[1] + ($to[1] - $from[1]) * $ratio),
                $this->channel($from[2] + ($to[2] - $from[2]) * $ratio),
            );
            imageline($image, 0, $y, $width, $y, (int) $color);
        }

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return new ImageResult($bytes, $this->imageModel());
    }

    /**
     * @return int<0, 255>
     */
    private function channel(float $value): int
    {
        return max(0, min(255, (int) $value));
    }
}
