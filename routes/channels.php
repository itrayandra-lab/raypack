<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notification.user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('notification.division.{id}', function ($user, $id) {
    return $user->employee && (int) $user->employee->division_id === (int) $id;
});

Broadcast::channel('notification.global', function () {
    return true;
});

Broadcast::channel('conversation.{id}', function ($user, $id) {
    return \App\Models\ConversationParticipant::where('conversation_id', $id)
        ->where('participant_type', 'user')
        ->where('participant_id', $user->id)
        ->exists();
});

Broadcast::channel('crp-reviews', function ($user) {
    return $user->can('view review customer request price formulas');
});
