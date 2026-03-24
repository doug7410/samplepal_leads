<?php

namespace App\Decorators\EmailContent;

class TemplateVariableProcessor extends EmailContentDecorator
{
    protected function applyDecoration(string $content, object $campaign, object $contact): string
    {
        $replacements = [
            '{{first_name}}' => $contact->first_name ?? '',
            '{{last_name}}' => $contact->last_name ?? '',
            '{{full_name}}' => trim(($contact->first_name ?? '').' '.($contact->last_name ?? '')),
            '{{email}}' => $contact->email ?? '',
            '{{company}}' => $contact->office->territory->name ?? '',
            '{{job_title}}' => $contact->job_title ?? '',
            '{{campaign_name}}' => $campaign->name ?? '',
            '{{campaign_id}}' => (string) ($campaign->id ?? ''),
            '{{date}}' => now()->format('F j, Y'),
        ];

        if (strpos($content, '{{recipients}}') !== false && isset($contact->office_id) && $contact->office_id) {
            $territory = $contact->office->territory;
            $territoryContacts = $territory
                ? $territory->contacts()->whereNotNull('email')->where('contacts.id', '!=', $contact->id)->get()
                : collect();

            $territoryContacts->prepend($contact);

            $replacements['{{recipients}}'] = \App\Helpers\RecipientsFormatter::format($territoryContacts);
        }

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }
}
