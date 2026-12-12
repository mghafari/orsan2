<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Hekmatinasser\Verta\Verta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginAttemptController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'string', 'max:10'],
            'to' => ['nullable', 'string', 'max:10'],
        ]);
        $from = $this->day($filters['from'] ?? null, 'from');
        $to = $this->day($filters['to'] ?? null, 'to');
        if ($from && $to && $to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'تاریخ پایان باید برابر یا بعد از تاریخ شروع باشد.']);
        }

        $query = DB::table('login_attempts as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->select('a.*', 'u.name as user_name');
        if (!empty($filters['user_id'])) {
            $query->where('a.user_id', $filters['user_id']);
        }
        if ($from) {
            $query->where('a.attempted_at', '>=', $from->utc());
        }
        if ($to) {
            $query->where('a.attempted_at', '<', $to->addDay()->utc());
        }

        return view('admin.login-attempts.index', [
            'attempts' => $query->orderByDesc('a.attempted_at')->orderByDesc('a.id')->paginate(30)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name', 'mobile']),
        ]);
    }

    private function day(?string $value, string $field): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }
        $value = Verta::faToEnNumbers(Verta::arToEnNumbers($value));
        if (!preg_match('~^([1-9][0-9]{3})/([0-9]{1,2})/([0-9]{1,2})$~D', $value, $parts)
            || !Verta::isValidDate((int) $parts[1], (int) $parts[2], (int) $parts[3])) {
            throw ValidationException::withMessages([$field => 'تاریخ شمسی معتبر را با قالب سال/ماه/روز وارد کنید.']);
        }
        [$year, $month, $day] = Verta::jalaliToGregorian((int) $parts[1], (int) $parts[2], (int) $parts[3]);
        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'Asia/Tehran');
    }
}
