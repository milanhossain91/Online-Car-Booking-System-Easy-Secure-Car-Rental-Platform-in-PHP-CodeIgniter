<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactPage;
use App\Models\ContactPageFaq;
use Illuminate\Http\Request;

class ContactPageController extends Controller
{
     public function show($id)
    {
        $contactPage = ContactPage::with('faqs')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $contactPage
        ]);
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'call_available_time' => 'nullable|string|max:255',
            'call_phone_number' => 'nullable|string|max:255',
            'email_message' => 'nullable|string',
            'email_address' => 'nullable|email|max:255',
            'visit_message' => 'nullable|string',
            'visit_address' => 'nullable|string|max:255',
        ]);

        $contactPage = ContactPage::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Contact Page created successfully',
            'data' => $contactPage
        ], 201);
    }

    /**
     * Update an existing Contact Page
     */
    public function update(Request $request, $id)
    {
        $contactPage = ContactPage::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'call_available_time' => 'nullable|string|max:255',
            'call_phone_number' => 'nullable|string|max:255',
            'email_message' => 'nullable|string',
            'email_address' => 'nullable|email|max:255',
            'visit_message' => 'nullable|string',
            'visit_address' => 'nullable|string|max:255',
        ]);

        $contactPage->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Contact Page updated successfully',
            'data' => $contactPage
        ]);
    }
    public function storeFAQ(Request $request, $contactPageId)
    {
        $contactPage = ContactPage::findOrFail($contactPageId);

        // Validate an array of FAQs
        $validated = $request->validate([
            'faqs' => 'required|array|min:1',
            'faqs.*.question' => 'required|string',
            'faqs.*.answer' => 'required|string',
        ]);

        $faqsData = [];
        foreach ($validated['faqs'] as $faq) {
            $faqsData[] = [
                'question' => $faq['question'],
                'answer' => $faq['answer']
            ];
        }

        // Option 1: Append new FAQs
        $contactPage->faqs()->createMany($faqsData);

        return response()->json([
            'success' => true,
            'message' => 'FAQs added successfully',
            'data' => $contactPage->faqs()->latest()->get()
        ], 201);
    }
    public function updateFAQ(Request $request, $contactPageId)
    {
        $contactPage = ContactPage::findOrFail($contactPageId);

            $validated = $request->validate([
                'faqs' => 'required|array|min:1',
                'faqs.*.id' => 'sometimes|exists:contact_page_faqs,id',
                'faqs.*.question' => 'required|string',
                'faqs.*.answer' => 'required|string',
            ]);

            foreach ($validated['faqs'] as $faq) {
                if (isset($faq['id'])) {
                    // Update existing FAQ
                    $existingFaq = ContactPageFaq::find($faq['id']);
                    if ($existingFaq) {
                        $existingFaq->update([
                            'question' => $faq['question'],
                            'answer' => $faq['answer']
                        ]);
                    }
                } else {
                    // Create new FAQ
                    $contactPage->faqs()->create([
                        'question' => $faq['question'],
                        'answer' => $faq['answer']
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'FAQs updated successfully',
                'data' => $contactPage->faqs()->latest()->get()
            ]);
        }

    /**
     * Update an existing FAQ
     */
}
