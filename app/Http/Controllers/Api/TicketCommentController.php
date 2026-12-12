<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class TicketCommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('comment', $ticket);

        $comment = $ticket->comments()->make($request->validated());
        $comment->user_id = $request->user()->id;
        $comment->save();

        return (new CommentResource($comment->load('user')))
            ->response()
            ->setStatusCode(201);
    }
}