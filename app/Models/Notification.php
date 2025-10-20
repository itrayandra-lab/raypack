<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Notification extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['message', 'to_user_id', 'from_user_id'];

    /**
     * Create a new notification.
     *
     * @param string $message The notification message
     * @param string $toUserEmail The email of the recipient user
     * @param int|null $fromUserId The ID of the sender user (defaults to logged-in user ID)
     * @return Notification The created notification instance
     * @throws \Exception If creation fails or user not found
     */
    public static function createNotification(string $message, string $toUserEmail, ?int $fromUserId = null): Notification
    {
        try {
            $toUser = User::where('email', $toUserEmail)->first();

            if (!$toUser) {
                throw new \Exception('Recipient user with email ' . $toUserEmail . ' not found.');
            }

            $fromUserId = $fromUserId ?? Auth::id();

            return self::create([
                'message' => $message,
                'to_user_id' => $toUser->id,
                'from_user_id' => $fromUserId,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create notification: ' . $e->getMessage(), [
                'message' => $message,
                'to_user_email' => $toUserEmail,
                'from_user_id' => $fromUserId,
            ]);
            throw $e;
        }
    }
}