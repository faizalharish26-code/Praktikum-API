<?php

namespace App\Http\Resources;

use App\Models\Blog;
use App\Support\BlogContentAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Blog
 */
class BlogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $analyzer = new BlogContentAnalyzer;
        $content = (string) ($this->content ?? '');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'excerpt' => $analyzer->excerpt($content),
            'word_count' => $analyzer->wordCount($content),
            'reading_time_minutes' => $analyzer->estimatedReadingMinutes($content),
            'date' => $this->created_at?->diffForHumans(),
            'user_id' => $this->user_id,
            'user' => [
                'id' => $this->whenLoaded('user', fn (): ?int => $this->user?->id),
                'name' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
