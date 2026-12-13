<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\MedicalRecordService;

final class RecordController extends Controller
{
    public function __construct(private readonly MedicalRecordService $records)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->ok(['records' => $this->toArrays($this->records->listFor($user))]);
    }

    public function store(Request $request, User $user): Response
    {
        $record = $this->records->create($user, $request->input());
        return $this->ok(['id' => $record->id, 'record' => $record->toArray()], 201);
    }

    public function update(Request $request, User $user): Response
    {
        $record = $this->records->update($user, $this->id($request), $request->input());
        return $this->ok(['record' => $record->toArray()]);
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->records->delete($user, $this->id($request));
        return $this->ok(['message' => 'Care record deleted.']);
    }
}
