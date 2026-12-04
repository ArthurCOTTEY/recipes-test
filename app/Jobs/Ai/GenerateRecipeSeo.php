<?php

namespace App\Jobs\Ai;

use App\Services\Ai\AiGateway;
use App\Services\Ai\Tasks\RecipeSeoTask;

class GenerateRecipeSeo extends AiJob
{
    protected function run(AiGateway $gateway): void
    {
        $recipe = $this->recipe();
        $locale = (string) $this->generation->locale;
        $task = app(RecipeSeoTask::class);

        $result = $gateway->structured($this->generation, $task->request($recipe, $locale));

        $task->translation($recipe, $locale)->update($task->validate($result->data));
    }
}
