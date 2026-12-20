<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index()
    {
        return view('members.index');
    }

    public function apiData()
    {
        $members = Member::withCount('transactions')
            ->latest()
            ->get()
            ->values()
            ->map(function (Member $member, int $index) {
                $data = $member->toArray();
                $data['number'] = $index + 1;

                return $data;
            });

        return response()->json($members);
    }

    public function create()
    {
        $nextCode = $this->generateMemberCode();

        return view('members.create', compact('nextCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_code' => 'nullable|string|max:50|unique:members,member_code',
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:members,email',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'points' => 'nullable|integer|min:0',
        ]);

        if (empty($validated['member_code'])) {
            $validated['member_code'] = $this->generateMemberCode();
        }

        $validated['points'] = $validated['points'] ?? 0;

        Member::create($validated);

        return redirect()->route('members.index')->with('success', 'Member berhasil ditambahkan.');
    }

    public function edit(Member $member)
    {
        return view('members.edit', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'member_code' => 'required|string|max:50|unique:members,member_code,' . $member->id,
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:members,email,' . $member->id,
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'points' => 'required|integer|min:0',
        ]);

        $member->update($validated);

        return redirect()->route('members.index')->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        $member->delete();

        return redirect()->route('members.index')->with('success', 'Member berhasil dihapus.');
    }

    private function generateMemberCode(): string
    {
        $lastId = (int) Member::max('id');
        $sequence = $lastId + 1;

        do {
            $code = 'MBR-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Member::where('member_code', $code)->exists());

        return $code;
    }
}
