<?php

namespace App\Notifications;

use App\Models\Homework;
use App\Models\TenantUser;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class HomeworkAssigned extends Notification
{
    use Queueable;

    public function __construct(
        public Homework $homework
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $typeLabel = $this->homework->type === Homework::TYPE_CLASSWORK ? 'Classwork' : 'Homework';
        $dueSuffix = $this->homework->due_date
            ? ' (Due: '.$this->homework->due_date->format('d M').')'
            : '';

        return [
            'type' => 'homework',
            'title' => "{$typeLabel} [{$this->homework->subject_name}]: {$this->homework->title}",
            'message' => Str::limit(strip_tags((string) ($this->homework->description ?: $this->homework->title)), 100).$dueSuffix,
            'url' => $this->resolveUrl($notifiable),
            'icon' => 'tabler-notebook',
            'color' => $this->homework->type === Homework::TYPE_CLASSWORK ? 'info' : 'primary',
            'homework_id' => $this->homework->id,
        ];
    }

    protected function resolveUrl(object $notifiable): string
    {
        if ($notifiable instanceof TenantUser && $notifiable->isStudent()) {
            return route('tenant.student.homework').'#homework-'.$this->homework->id;
        }

        if ($notifiable instanceof TenantUser && $notifiable->isParent()) {
            $notifiable->loadMissing('parentProfile.students');
            $matchingChild = $notifiable->parentProfile?->students->first(function ($student): bool {
                return (int) $student->class_id === (int) $this->homework->class_id
                    && ($this->homework->section_id === null || (int) $student->section_id === (int) $this->homework->section_id);
            });

            if ($matchingChild) {
                return route('tenant.parent-portal.homework', $matchingChild->id).'#homework-'.$this->homework->id;
            }

            return route('tenant.parent-portal.dashboard');
        }

        return route('tenant.homework.show', $this->homework->id);
    }
}
