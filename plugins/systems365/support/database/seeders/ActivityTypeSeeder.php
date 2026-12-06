<?php

namespace Systems365\Support\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\ActivityChainingType;
use Systems365\Support\Enums\ActivityDecorationType;
use Systems365\Support\Enums\ActivityDelayFrom;
use Systems365\Support\Enums\ActivityDelayUnit;
use Systems365\Support\Enums\ActivityTypeAction;

class ActivityTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $creator = User::find(1);

        $meetingActivityType = [
            'sort'                   => 1,
            'delay_count'            => 1,
            'triggered_next_type_id' => null,
            'default_user_id'        => null,
            'creator_id'             => $creator?->id,
            'delay_unit'             => ActivityDelayUnit::DAYS->value,
            'delay_from'             => ActivityDelayFrom::CURRENT_DATE->value,
            'icon'                   => 'heroicon-c-arrow-up',
            'decoration_type'        => ActivityDecorationType::ALERT->value,
            'chaining_type'          => ActivityChainingType::SUGGEST->value,
            'category'               => ActivityTypeAction::MEETING->value,
            'name'                   => 'Meeting',
            'plugin'                 => 'support',
            'summary'                => 'Meeting',
            'is_active'              => true,
        ];

        $meetingId = DB::table('activity_types')->insertGetId($meetingActivityType);

        $activityTypes = [
            [
                'sort'                   => 1,
                'delay_count'            => 1,
                'triggered_next_type_id' => null,
                'default_user_id'        => null,
                'creator_id'             => $creator?->id,
                'delay_unit'             => ActivityDelayUnit::DAYS->value,
                'delay_from'             => ActivityDelayFrom::CURRENT_DATE->value,
                'icon'                   => 'heroicon-c-arrow-up',
                'decoration_type'        => ActivityDecorationType::ALERT->value,
                'chaining_type'          => ActivityChainingType::SUGGEST->value,
                'category'               => ActivityTypeAction::DEFAULT->value,
                'name'                   => 'Exception',
                'summary'                => 'Exception',
                'plugin'                 => 'support',
                'is_active'              => true,
            ],
            [
                'sort'                   => 1,
                'delay_count'            => 1,
                'triggered_next_type_id' => null,
                'default_user_id'        => null,
                'creator_id'             => $creator?->id,
                'delay_unit'             => ActivityDelayUnit::DAYS->value,
                'delay_from'             => ActivityDelayFrom::CURRENT_DATE->value,
                'icon'                   => 'heroicon-c-arrow-up',
                'decoration_type'        => ActivityDecorationType::ALERT->value,
                'chaining_type'          => ActivityChainingType::SUGGEST->value,
                'category'               => ActivityTypeAction::DEFAULT->value,
                'name'                   => 'To-Do',
                'summary'                => 'To-Do',
                'plugin'                 => 'support',
                'is_active'              => true,
            ],
            [
                'sort'                   => 1,
                'delay_count'            => 1,
                'triggered_next_type_id' => null,
                'default_user_id'        => null,
                'creator_id'             => $creator?->id,
                'delay_unit'             => ActivityDelayUnit::DAYS->value,
                'delay_from'             => ActivityDelayFrom::CURRENT_DATE->value,
                'icon'                   => 'heroicon-c-arrow-up',
                'decoration_type'        => ActivityDecorationType::ALERT->value,
                'chaining_type'          => ActivityChainingType::SUGGEST->value,
                'category'               => ActivityTypeAction::UPLOAD_FILE->value,
                'name'                   => 'Call',
                'summary'                => 'Call',
                'plugin'                 => 'support',
                'is_active'              => true,
            ],
        ];

        DB::table('activity_types')->insert($activityTypes);

        DB::table('activity_types')
            ->where('id', $meetingId)
            ->update(['triggered_next_type_id' => $meetingId]);
    }
}
