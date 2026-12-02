<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Tour;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function store(Request $request, ?Tour $tour = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $inquiry = Inquiry::create($data + [
            'tour_id' => $tour?->id,
            'created_at' => now(),
        ]);

        $this->notifications->notify(
            $tour ? NotificationService::NEW_QUESTION : NotificationService::NEW_INQUIRY,
            $tour ? 'New question about '.$tour->title : 'New inquiry from '.$data['name'],
            sprintf('%s (%s): %s', $data['name'], $data['email'], str($data['subject'] ?? $data['message'])->limit(120)),
            route('admin.inquiries.show', $inquiry),
            $inquiry,
        );

        return back()->with('status', 'Thanks for reaching out — we will get back to you shortly.');
    }
}
