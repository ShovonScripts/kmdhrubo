<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Achievement;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\SocialLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Profile
 */
class ProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $education = $this->educations
            ->where('is_visible', true)
            ->values()
            ->map(fn (Education $item): array => [
                'id' => $item->id,
                'institution' => $item->institution,
                'degree' => $item->degree,
                'field_of_study' => $item->field_of_study,
                'location' => $item->location,
                'start_date' => $item->start_date?->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'is_current' => $item->is_current,
                'description' => $item->description,
            ])->all();

        $experience = $this->experiences
            ->where('is_visible', true)
            ->values()
            ->map(fn (Experience $item): array => [
                'id' => $item->id,
                'organization' => $item->organization,
                'role_title' => $item->role_title,
                'type' => $item->type->value,
                'location' => $item->location,
                'start_date' => $item->start_date->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'is_current' => $item->is_current,
                'description' => $item->description,
            ])->all();

        $timeline = $this->experiences
            ->where('is_visible', true)
            ->where('show_on_timeline', true)
            ->map(fn (Experience $item): array => [
                'date' => $item->start_date->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'kind' => $item->type->value,
                'title' => $item->role_title,
                'subtitle' => $item->organization,
                'description' => $item->description,
            ])
            ->concat(
                Achievement::query()
                    ->published()
                    ->where('show_on_timeline', true)
                    ->get()
                    ->map(fn (Achievement $a): array => [
                        'date' => $a->achieved_on->format('Y-m-d'),
                        'end_date' => null,
                        'kind' => 'achievement',
                        'title' => $a->title,
                        'subtitle' => $a->issuer ?? '',
                        'description' => $a->description,
                    ])
            )
            ->sortByDesc('date')
            ->values()
            ->all();

        return [
            'display_name' => $this->display_name,
            'headline' => $this->headline,
            'designations' => $this->designations ?? [],
            'short_bio' => $this->short_bio,
            'bio' => [
                'content' => $this->bio_json,
                'content_text' => $this->bio_text,
                'content_media' => (object) [],
            ],
            'portrait' => $this->portrait ? MediaResource::make($this->portrait) : null,
            'location' => $this->location,
            'public_email' => $this->public_email,
            'research_interests' => $this->research_interests ?? [],
            'expertise' => $this->expertise ?? [],
            'cv' => $this->cv ? [
                'url' => $this->cv->url(),
                'size_bytes' => $this->cv->size_bytes,
            ] : null,
            'social_links' => $this->socialLinks
                ->where('is_visible', true)
                ->values()
                ->map(fn (SocialLink $link): array => [
                    'platform' => $link->platform,
                    'label' => $link->label,
                    'url' => $link->url,
                    'is_academic' => $link->is_academic,
                ])->all(),
            'education' => $education,
            'experience' => $experience,
            'timeline' => $timeline,
        ];
    }
}
