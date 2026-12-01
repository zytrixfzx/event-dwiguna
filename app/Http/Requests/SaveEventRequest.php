<?php

namespace App\Http\Requests;

use App\Enums\EventPaymentMode;
use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('slug')) && filled($this->input('title'))) {
            $this->merge(['slug' => Str::slug((string) $this->input('title'))]);
        }

        $this->merge(['payment_mode' => EventPaymentMode::Free->value]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $eventId = $event instanceof Event ? $event->getKey() : null;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', Rule::unique('events', 'slug')->ignore($eventId)],
            'event_category_id' => ['nullable', Rule::exists('event_categories', 'id')],
            'description' => ['required', 'string'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'venue' => ['required', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'registration_deadline' => ['required', 'date', 'before_or_equal:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::enum(EventStatus::class)],
            'payment_mode' => ['required', Rule::in([EventPaymentMode::Free->value])],
            'ticket_types' => ['exclude'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'terms' => ['nullable', 'string'],
            'is_featured' => ['boolean'],
            'is_trending' => ['boolean'],
            'is_popular' => ['boolean'],
            'is_demo' => ['boolean'],
            'requires_attendance_for_certificate' => ['boolean'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day' => ['nullable', 'string', 'max:50'],
            'schedules.*.title' => ['required_with:schedules', 'string', 'max:150'],
            'schedules.*.starts_at' => ['required_with:schedules', 'date_format:H:i'],
            'schedules.*.ends_at' => ['nullable', 'date_format:H:i'],
            'schedules.*.description' => ['nullable', 'string'],
            'speakers' => ['nullable', 'array'],
            'speakers.*.name' => ['required_with:speakers', 'string', 'max:150'],
            'speakers.*.role' => ['nullable', 'string', 'max:150'],
            'speakers.*.bio' => ['nullable', 'string'],
            'faqs' => ['nullable', 'array'],
            'faqs.*.question' => ['required_with:faqs', 'string', 'max:255'],
            'faqs.*.answer' => ['required_with:faqs', 'string'],
        ];
    }
}
