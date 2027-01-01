<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\ToggleAttendanceRequest;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Display Field Attendance Portal scoped to Manager/DPI divisions. (GPL-97)
     */
    public function index(Request $request): Response
    {
        $eventId = $request->filled('event_id') ? (int) $request->query('event_id') : null;

        return Inertia::render(
            'Manager/AttendancePortal',
            $this->attendanceService->getPortalData($request->user(), $eventId)
        );
    }

    /**
     * Toggle participant presence idempotently (Hari-H guard + Anti-IDOR + soft-revoke). (GPL-97)
     */
    public function toggle(ToggleAttendanceRequest $request): JsonResponse
    {
        $result = $this->attendanceService->toggle(
            $request->user(),
            (int) $request->validated('registration_id'),
            $request->boolean('present')
        );

        return response()->json($result);
    }
}
