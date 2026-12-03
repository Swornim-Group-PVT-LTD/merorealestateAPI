<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AgentController extends LegacyRecordController
{
    protected const MODEL = Agent::class;

    protected const PREFIX = 'agent01';

    protected const REQUIRED = ['agentName', 'agentCode'];

    protected const UPLOAD = ['imgfile', 'agent01profile_img_path', 'AgentProfileImages'];

    protected const FIELDS = [
        'agentName' => ['agent01name', 'string|max:10000'],
        'agentCode' => ['agent01code', 'string|max:10000'],
        'designation' => ['agent01designation', 'string|max:10000'],
        'address' => ['agent01address', 'string|max:10000'],
        'experience' => ['agent01experience', 'string|max:10000'],
        'email' => ['agent01email', 'email|max:255'],
        'skill' => ['agent01skill', 'string|max:10000'],
        'contact' => ['agent01contact', 'string|max:10000'],
        'description' => ['agent01description', 'string|max:10000'],
        'fbLink' => ['agent01fb_link', 'string|max:10000'],
        'websiteLink' => ['agent01website_link', 'string|max:10000'],
        'linkedInLink' => ['agent01linked_in_profile', 'string|max:10000'],
    ];

    protected const DEFAULTS = [
        'agent01name' => '',
        'agent01code' => '',
        'agent01designation' => '',
        'agent01address' => '',
        'agent01experience' => '',
        'agent01email' => '',
        'agent01skill' => '',
        'agent01contact' => '',
        'agent01description' => '',
        'agent01fb_link' => '',
        'agent01website_link' => '',
        'agent01linked_in_profile' => '',
        'agent01profile_img_path' => '',
    ];

    public function index(Request $request)
    {
        return $this->respondWithList($this->activeRecords()->where('agent01status', true));
    }

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + $this->auditDates($record) + [
            'agentImgPath' => str_replace('\\', '/', $record->agent01profile_img_path ?? ''),
        ];
    }
}
