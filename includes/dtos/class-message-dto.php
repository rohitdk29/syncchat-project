<?php
/**
 * Message response DTO.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Message_DTO
 */
class RT_Chat_Message_DTO {

	/**
	 * @param RT_Chat_Message   $message     Message model.
	 * @param RT_Chat_Chat_User $sender      Sender profile (optional).
	 * @param string            $status      read|delivered|sent.
	 * @return array<string, mixed>
	 */
	public static function from_model( RT_Chat_Message $message, $sender = null, $status = 'sent' ) {
		$data = array(
			'id'              => $message->id,
			'room_id'         => $message->room_id,
			'sender_id'       => $message->sender_id,
			'body'            => $message->body,
			'message_type'    => $message->message_type,
			'sentiment_score' => $message->sentiment_score,
			'mood_tag'        => $message->mood_tag,
			'reply_to_id'     => $message->reply_to_id,
			'is_deleted'      => $message->is_deleted,
			'status'          => $status,
			'created_at'      => $message->created_at,
		);

		if ( $sender instanceof RT_Chat_Chat_User ) {
			$data['sender'] = $sender->to_public_array();
		}

		return $data;
	}
}
