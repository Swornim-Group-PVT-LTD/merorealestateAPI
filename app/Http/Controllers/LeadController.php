<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\MenuCategory;
use Illuminate\Database\Eloquent\Model;

class LeadController extends LegacyRecordController
{
    protected const MODEL = Lead::class;

    protected const PREFIX = 'lead01';

    protected const REQUIRED = ['firstName'];

    protected const FIELDS = [
        'firstName' => ['lead0first_name', 'string|max:10000'],
        'middleName' => ['lead0middle_name', 'string|max:10000'],
        'lastName' => ['lead0last_name', 'string|max:10000'],
        'address' => ['lead01address', 'string|max:10000'],
        'phonenumber' => ['lead01phone_number', 'string|max:10000'],
        'email' => ['lead01email', 'email|max:255'],
        'property' => ['lead01property', 'string|max:10000'],
        'category' => ['lead01category', 'string|max:10000'],
        'agent' => ['lead01agent', 'string|max:10000'],
        'queryMessgae' => ['lead01query_message', 'string|max:10000'],
    ];

    protected const DEFAULTS = [
        'lead0first_name' => '',
        'lead0middle_name' => '',
        'lead0last_name' => '',
        'lead01address' => '',
        'lead01phone_number' => '',
        'lead01email' => '',
        'lead01property' => '',
        'lead01category' => '',
        'lead01agent' => '',
        'lead01query_message' => '',
    ];

    protected function allowsField(string $input, bool $creating): bool
    {
        return $creating;
    }

    protected function extraRules(bool $creating): array
    {
        return $creating ? [] : ['callstatus' => 'sometimes|required|in:called,pending,not_called'];
    }

    protected function beforeSave(Model $record, array $data, bool $creating): void
    {
        if ($creating) {
            $record->lead01call_status = 'not_called';
            $record->lead01category = MenuCategory::whereKey($data['category'] ?? '')->value('cat01category_title') ?? '';
            $record->lead01agent = Agent::whereKey($data['agent'] ?? '')->value('agent01name') ?? '';
        } elseif (isset($data['callstatus'])) {
            $record->lead01call_status = $data['callstatus'];
            $record->lead01status = $data['callstatus'] !== 'called';
        } elseif (array_key_exists('status', $data)) {
            $record->lead01call_status = null;
        }
    }

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + $this->auditDates($record) + [
            'callStatus' => $record->lead01call_status ?? ($record->lead01status ? 'pending' : 'called'),
        ];
    }
}
