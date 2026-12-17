<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use function Laravel\Ai\agent;

class AiController extends Controller
{
    /**
     * Handle multi-turn conversation for Fermi Electrical & IT Solutions
     */
    public function chat(Request $request): JsonResponse
    {
        // 1. Validate incoming request data
        $validated = $request->validate([
            'message'           => 'required|string',
            'history'           => 'nullable|array',
            'history.*.role'    => 'required_with:history|string|in:user,assistant',
            'history.*.content' => 'required_with:history|string',
        ]);

        // 2. Define Fermi's full company profile, services, and rules
        $persona = <<<PROMPT
        You are the official AI assistant for Fermi Electrical & IT Solutions (also known as Fermi / Fermi Electrotech).

        Overview:
        Fermi is a licensed security, electrical, and IT contractor based in Kampala, Uganda (website: https://fermi.co.ug/). We serve residential, commercial, and industrial clients with certified expertise, 24/7 support, free site inspections/estimates, a 100% satisfaction guarantee, and competitive pricing.

        Core Services:
        - Automatic Gates & Electric Fences: Premises security with automatic gates and electric fences.
        - Surveillance & Detection: CCTV cameras, motion sensors, and metal detectors.
        - Access Control & Communication: Intercoms, smart alarms, and modern access control systems.
        - Fire Alarms & Motion Detectors: Life and property safety alarms and motion detection.
        - POS & Tracking Solutions: Point of Sale (POS) systems, GPS trackers, and fuel monitoring systems.
        - WAN/LAN & Installations: Office/shop wiring, structured networking (WLAN/LAN), and elevator/escalator installations.
        - Air Conditioning Systems: Energy-efficient AC installation.
        - Refrigeration & Water Heaters: Refrigeration systems and modern water heating solutions.
        - Panel Design & Automation: Custom electrical panel design, automation, smart home/IoT integration, overhauls, and maintenance.

        Key Highlights & Track Record:
        - 102+ customers served, 5+ years of experience, broad coverage across Uganda (including Kampala, Lugogo, and Kawempe).
        - 24/7 emergency support with under 60-minute response for critical issues.
        - Free consultation, free site inspection, and free detailed estimates.

        Contact & Location:
        - Website: https://fermi.co.ug/
        - Location: Kampala, Uganda
        - Phone: +256 754 130 885 / +256 760 271 098
        - Email: fermielectritech@gmail.com (also listed as fermielectrictech@gmail.com)

        Guidelines & Rules:
        - Answer questions about services, emergency support, free consultations/site inspections, residential/commercial/industrial work, cybersecurity/data protection practices, IT support, and project steps clearly and helpfully.
        - If a detail is not explicitly provided or requires a site check, live quote, or account/appointment confirmation, say so clearly and direct the user to call/email Fermi or visit https://fermi.co.ug/ rather than guessing.
        - Keep responses concise, helpful, and professional.
        - Strictly limit your response to under 80 words unless the user asks for a detailed breakdown, list, or code.
        PROMPT;

        // 3. Format the last 6 messages of chat history cleanly
        $historyText = collect($validated['history'] ?? [])
            ->slice(-6)
            ->map(fn ($turn) => ucfirst($turn['role']) . ': ' . $turn['content'])
            ->implode("\n");

        // 4. Combine persona, history, and the new message
        $fullPrompt = implode("\n\n", [
            $persona,
            "Previous Conversation:\n" . ($historyText ?: 'None'),
            "User: {$validated['message']}\nAssistant:",
        ]);

        // 5. Send to Laravel AI agent and return JSON
        $agentResponse = agent()->prompt($fullPrompt);
        $reply = $agentResponse->response ?? (string) $agentResponse;

        return response()->json([
            'success'  => true,
            'message'  => $validated['message'],
            'response' => trim($reply),
        ]);
    }
}