<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Services\AttendanceOvertimeCalculator;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function index(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $user = auth()->user();
        $month = $request->input('month', date('Y-m'));
        $companyId = $user->company_id;

        $staff = \App\Models\User::whereIn('role', ['tailor', 'artisan', 'staff'])
            ->where('company_id', $companyId)
            ->with(['staffSalary', 'salaryPayments' => function($q) use ($month) {
                $q->where('month_year', $month);
            }, 'attendances' => function($q) use ($month) {
                $q->where('date', 'like', $month . '%');
            }])
            ->get();

        foreach ($staff as $user) {
            foreach ($user->attendances as $attendance) {
                if ((int) $attendance->overtime_minutes === 0) {
                    $attendance->overtime_minutes = $overtimeCalculator->calculate(
                        $user,
                        $attendance->date,
                        $attendance->status,
                        $attendance->check_in,
                        $attendance->check_out
                    );
                }
            }
        }
            
        $startOfMonth = \Carbon\Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = \Carbon\Carbon::parse($month . '-01')->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        $holidays = \App\Models\Holiday::where('company_id', $companyId)
            ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->pluck('date')
            ->toArray();

        foreach ($staff as $user) {
            $baseSalary = $user->staffSalary->base_salary ?? 0;
            $salaryType = $user->staffSalary->type ?? 'monthly';
            $joiningDate = $user->joining_date;
            $leavingDate = $user->leaving_date;

            // Parse dates safely
            $joiningCarbon = null;
            if ($joiningDate) {
                try {
                    $joiningCarbon = \Carbon\Carbon::parse($joiningDate);
                } catch (\Exception $e) {}
            }

            $leavingCarbon = null;
            if ($leavingDate) {
                try {
                    $leavingCarbon = \Carbon\Carbon::parse($leavingDate);
                } catch (\Exception $e) {}
            }

            // Calculate active range in the month
            $activeStart = $startOfMonth->copy();
            $activeEnd = $endOfMonth->copy();

            if ($joiningCarbon) {
                if ($joiningCarbon->gt($endOfMonth)) {
                    $activeStart = null;
                } elseif ($joiningCarbon->gt($startOfMonth)) {
                    $activeStart = $joiningCarbon->copy();
                }
            }

            if ($leavingCarbon) {
                if ($leavingCarbon->lt($startOfMonth)) {
                    $activeEnd = null;
                } elseif ($leavingCarbon->lt($endOfMonth)) {
                    $activeEnd = $leavingCarbon->copy();
                }
            }

            // Calculate prorate ratio
            $prorateRatio = 1.0;
            $prorationDetails = '';
            if (is_null($activeStart) || is_null($activeEnd) || $activeStart->gt($activeEnd)) {
                $prorateRatio = 0.0;
                if ($joiningCarbon && $joiningCarbon->gt($endOfMonth)) {
                    $prorationDetails = 'Joined after this month.';
                } elseif ($leavingCarbon && $leavingCarbon->lt($startOfMonth)) {
                    $prorationDetails = 'Left before this month.';
                } else {
                    $prorationDetails = 'Not active this month.';
                }
            } else {
                $activeDays = $activeEnd->day - $activeStart->day + 1;
                if ($activeDays < $daysInMonth) {
                    $prorateRatio = $activeDays / $daysInMonth;
                    if ($joiningCarbon && $joiningCarbon->gt($startOfMonth) && $leavingCarbon && $leavingCarbon->lt($endOfMonth)) {
                        $prorationDetails = "Active from " . $activeStart->format('d M Y') . " to " . $activeEnd->format('d M Y') . " ({$activeDays}/{$daysInMonth} days).";
                    } elseif ($joiningCarbon && $joiningCarbon->gt($startOfMonth)) {
                        $prorationDetails = "Joined mid-month on " . $joiningCarbon->format('d M Y') . " ({$activeDays}/{$daysInMonth} active days).";
                    } else {
                        $prorationDetails = "Left mid-month on " . $leavingCarbon->format('d M Y') . " ({$activeDays}/{$daysInMonth} active days).";
                    }
                }
            }

            // Sandwich Rule logic: Check if weekends/holidays are sandwiched by absences
            $staffWeekends = explode(',', $user->effective_weekends);
            $sandwichAbsents = 0;
            $sandwichedDaysList = [];

            if ($prorateRatio > 0.0) {
                for ($d = $activeStart->day; $d <= $activeEnd->day; $d++) {
                    $dateStr = $startOfMonth->copy()->day($d)->format('Y-m-d');
                    $carbonDate = \Carbon\Carbon::parse($dateStr);
                    $dayOfWeek = $carbonDate->format('l');

                    $isWeekend = in_array($dayOfWeek, $staffWeekends);
                    $isHoliday = in_array($dateStr, $holidays);

                    if ($isWeekend || $isHoliday) {
                        // 1. Find nearest preceding working day
                        $precedingAbsent = false;
                        $prevDay = $d - 1;
                        while ($prevDay >= 1) {
                            $prevDateStr = $startOfMonth->copy()->day($prevDay)->format('Y-m-d');
                            $prevCarbon = \Carbon\Carbon::parse($prevDateStr);
                            $prevIsWeekend = in_array($prevCarbon->format('l'), $staffWeekends);
                            $prevIsHoliday = in_array($prevDateStr, $holidays);
                            if (!$prevIsWeekend && !$prevIsHoliday) {
                                $status = $user->attendances->firstWhere('date', $prevDateStr)?->status;
                                if ($status === 'absent') {
                                    $precedingAbsent = true;
                                }
                                break;
                            }
                            $prevDay--;
                        }

                        // 2. Find nearest succeeding working day
                        $succeedingAbsent = false;
                        $nextDay = $d + 1;
                        while ($nextDay <= $daysInMonth) {
                            $nextDateStr = $startOfMonth->copy()->day($nextDay)->format('Y-m-d');
                            $nextCarbon = \Carbon\Carbon::parse($nextDateStr);
                            $nextIsWeekend = in_array($nextCarbon->format('l'), $staffWeekends);
                            $nextIsHoliday = in_array($nextDateStr, $holidays);
                            if (!$nextIsWeekend && !$nextIsHoliday) {
                                $status = $user->attendances->firstWhere('date', $nextDateStr)?->status;
                                if ($status === 'absent') {
                                    $succeedingAbsent = true;
                                }
                                break;
                            }
                            $nextDay++;
                        }

                        if ($precedingAbsent && $succeedingAbsent) {
                            $sandwichAbsents++;
                            $sandwichedDaysList[] = $carbonDate->format('d M');
                        }
                    }
                }
            }

            // 2. Attendance & Salary calculations
            $calculatedSalary = 0.00;
            $details = [];
            $today = now()->format('Y-m-d');

            if ($prorateRatio == 0.0) {
                $calculatedSalary = 0.00;
                $details[] = 'Not active (' . ($prorationDetails ?: 'Joined after or left before this month') . ').';
            } elseif ($salaryType === 'daily') {
                // Daily wage calculation - only count past dates
                $presentCount = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->where('status', 'present')
                    ->count();
                $halfDayCount = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->where('status', 'half_day')
                    ->count();
                $payableDays = $presentCount + ($halfDayCount * 0.5);

                $calculatedSalary = $baseSalary * $payableDays;
                $details[] = "Daily rate: " . number_format($baseSalary, 2) . ". Payable days: {$payableDays} ({$presentCount} present, {$halfDayCount} half-days).";

                // --- Overtime Calculation for Daily Wage ---
                $company = $user->company;
                $otMultiplier = $company->overtime_multiplier ?? 1.50;
                $otMinutes = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->sum('overtime_minutes');

                if ($otMinutes > 0) {
                    $otHours = round($otMinutes / 60, 2);
                    $hourlyRate = $baseSalary / 8;
                    $otPay = round($otHours * $hourlyRate * $otMultiplier, 2);
                    $calculatedSalary += $otPay;
                    $details[] = "Overtime: {$otHours} hrs × ₹" . number_format($hourlyRate, 2) . " × {$otMultiplier}x = +₹" . number_format($otPay, 2) . " ({$otMinutes} minutes).";
                }
            } else {
                // Monthly wage calculation
                $proratedBase = $baseSalary * $prorateRatio;
                if ($prorateRatio < 1.0) {
                    $details[] = "Base Salary prorated from " . number_format($baseSalary, 2) . " to " . number_format($proratedBase, 2) . " for active period.";
                } else {
                    $details[] = "Base Salary: " . number_format($baseSalary, 2) . ".";
                }

                $absentCount = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->where('status', 'absent')
                    ->count();
                $halfDayCount = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->where('status', 'half_day')
                    ->count();
                $directAbsentDays = $absentCount + ($halfDayCount * 0.5);
                $unpaidDays = $directAbsentDays + $sandwichAbsents;

                if ($unpaidDays > 0) {
                    $deduction = $unpaidDays * ($baseSalary / $daysInMonth);
                    $calculatedSalary = max(0, $proratedBase - $deduction);
                    if ($sandwichAbsents > 0) {
                        $details[] = "Deduction for {$unpaidDays} unpaid days ({$directAbsentDays} direct absent + {$sandwichAbsents} sandwiched holidays/weekends [" . implode(', ', $sandwichedDaysList) . "]): -" . number_format($deduction, 2) . ".";
                    } else {
                        $details[] = "Deduction for {$directAbsentDays} absent/half-days: -" . number_format($deduction, 2) . ".";
                    }
                } else {
                    $calculatedSalary = $proratedBase;
                }

                // --- Overtime Calculation ---
                $company = $user->company;
                $otMultiplier = $company->overtime_multiplier ?? 1.50;
                $otMinutes = $user->attendances
                    ->where('date', '>=', $activeStart->format('Y-m-d'))
                    ->where('date', '<=', min($activeEnd->format('Y-m-d'), $today))
                    ->sum('overtime_minutes');

                if ($otMinutes > 0) {
                    $otHours = round($otMinutes / 60, 2);
                    // Hourly rate: base salary / days in month / 8 hours per day
                    $hourlyRate = $baseSalary / $daysInMonth / 8;
                    $otPay = round($otHours * $hourlyRate * $otMultiplier, 2);
                    $calculatedSalary += $otPay;
                    $details[] = "Overtime: {$otHours} hrs × ₹" . number_format($hourlyRate, 2) . " × {$otMultiplier}x = +₹" . number_format($otPay, 2) . " ({$otMinutes} minutes).";
                }
            }

            if ($prorationDetails && $prorateRatio > 0.0) {
                array_unshift($details, $prorationDetails);
            }

            $user->calculated_salary = round($calculatedSalary, 2);
            $user->calculation_details = implode(' ', $details);
        }
        
        $expenseAccounts = \App\Models\ChartOfAccount::where('company_id', $companyId)
            ->where('type', 'expense')
            ->get();
            
        $paymentMethods = \App\Models\ChartOfAccount::where('company_id', $companyId)
            ->whereIn('type', ['asset', 'liability'])
            ->get();

        return view('payroll.index', compact('staff', 'month', 'expenseAccounts', 'paymentMethods'));
    }

    public function updateSalary(Request $request) {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can update salary settings.');
        }

        $request->validate([
            'user_id' => ['required', 'exists:users,id', function ($attribute, $value, $fail) use ($user) {
                $targetUser = \App\Models\User::find($value);
                if (!$targetUser || $targetUser->company_id !== $user->company_id) {
                    $fail('The selected user must belong to your company.');
                }
            }],
            'base_salary' => 'required|numeric',
            'type' => 'required|in:monthly,daily'
        ]);

        \App\Models\StaffSalary::updateOrCreate(
            ['user_id' => $request->user_id],
            [
                'base_salary' => $request->base_salary,
                'type' => $request->type
            ]
        );

        return back()->with('success', 'Salary settings updated.');
    }

    public function postSalary(Request $request) {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can post salary.');
        }

        $request->validate([
            'user_id' => ['required', 'exists:users,id', function ($attribute, $value, $fail) use ($user) {
                $targetUser = \App\Models\User::find($value);
                if (!$targetUser || $targetUser->company_id !== $user->company_id) {
                    $fail('The selected user must belong to your company.');
                }
            }],
            'month' => 'required',
            'amount' => 'required|numeric',
            'deductions' => 'nullable|numeric',
            'bonuses' => 'nullable|numeric',
            'expense_account_id' => 'required|exists:chart_of_accounts,id',
            // payment_method_id is no longer required for accrual posting
        ]);

        $companyId = $user->company_id;

        // Ensure "Accounts Payable" account exists for liability
        $payableAccount = \App\Models\ChartOfAccount::firstOrCreate(
            ['company_id' => $companyId, 'name' => 'Accounts Payable'],
            ['code' => '2100', 'type' => 'liability', 'is_system' => true]
        );

        \Illuminate\Support\Facades\DB::transaction(function() use ($request, $companyId, $payableAccount) {
            // 1. Create Journal Entry
            $entry = \App\Models\JournalEntry::create([
                'company_id' => $companyId,
                'date' => date('Y-m-d'),
                'description' => "Salary Accrual for " . $request->month . " - User #" . $request->user_id,
                'reference_number' => 'SAL-' . time(), 
            ]);
            $entry->update(['reference_number' => 'SAL-' . $entry->id]);

            // 2. Debit Expense (Salary Account)
            $entry->items()->create([
                'account_id' => $request->expense_account_id,
                'debit' => $request->amount,
                'credit' => 0,
                'description' => "Salary Expense for " . $request->month,
            ]);

            // 3. Credit Liability (Accounts Payable - linked to Staff)
            $liabilityItem = $entry->items()->create([
                'account_id' => $payableAccount->id,
                'debit' => 0,
                'credit' => $request->amount,
                'description' => "Salary Payable",
                'contactable_id' => $request->user_id,
                'contactable_type' => \App\Models\User::class,
            ]);

            // 4. SYNC WITH LEGACY TRANSACTIONS TABLE
            // We credit the staff member in the legacy table to increase their "payable" balance
            $legacyTransaction = \App\Models\Transaction::create([
                'company_id' => $companyId,
                'journal_entry_id' => $entry->id,
                'account_id' => $payableAccount->id,
                'user_id' => $request->user_id,
                'type' => 'credit', // Credit increases liability/payable for staff
                'amount' => $request->amount,
                'description' => "Salary Accrual for " . $request->month,
                'date' => date('Y-m-d'),
            ]);

            // 5. Create Salary Payment Record (Status 'due' or 'unpaid' since it's an accrual)
            \App\Models\SalaryPayment::create([
                'company_id' => $companyId,
                'user_id' => $request->user_id,
                'month_year' => $request->month,
                'amount' => $request->amount,
                'deductions' => $request->deductions ?? 0,
                'bonuses' => $request->bonuses ?? 0,
                'status' => 'paid', // In this system, 'paid' might mean posted to ledger
                'payment_date' => date('Y-m-d'),
                'transaction_id' => $legacyTransaction->id,
            ]);
        });
        
        return back()->with('success', 'Salary posted to staff ledger successfully.');
    }

    public function payslip($id)
    {
        $user = auth()->user();
        $payment = \App\Models\SalaryPayment::with(['user', 'company'])->findOrFail($id);

        // Admin can view any company staff payslip; staff/tailor/artisan can view own only
        if ($user->role !== 'admin' && $payment->user_id !== $user->id) {
            abort(403, 'You can only view your own payslip.');
        }
        if ($payment->company_id != $user->company_id && !$user->is_super_admin) {
            abort(403);
        }

        $user = $payment->user;
        $company = $payment->company;
        $month = $payment->month_year;
        $startDate = Carbon::parse($month . '-01')->startOfMonth();
        $endDate = Carbon::parse($month . '-01')->endOfMonth();
        $daysInMonth = $startDate->daysInMonth;

        $attendances = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('date')
            ->get();

        $presentCount = $attendances->where('status', 'present')->count();
        $absentCount = $attendances->where('status', 'absent')->count();
        $halfDayCount = $attendances->where('status', 'half_day')->count();

        $weekends = array_map('trim', explode(',', $user->effective_weekends ?? ''));
        $holidays = $company->holidays()
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->pluck('date')
            ->toArray();

        $weekendDaysWorked = 0;
        $weekendOtMinutes = 0;
        $totalOtMinutes = 0;
        foreach ($attendances as $attendance) {
            $dayName = Carbon::parse($attendance->date)->format('l');
            $isWeekend = in_array($dayName, $weekends, true);
            $isHoliday = in_array($attendance->date, $holidays, true);

            if ($attendance->status === 'present' && ($isWeekend || $isHoliday)) {
                $weekendDaysWorked++;
            }

            $otMinutes = (int) ($attendance->overtime_minutes ?? 0);
            if ($otMinutes === 0 && $attendance->check_in && $attendance->check_out) {
                $otMinutes = (new AttendanceOvertimeCalculator())->calculate(
                    $user,
                    $attendance->date,
                    $attendance->status,
                    $attendance->check_in,
                    $attendance->check_out
                );
            }
            $totalOtMinutes += $otMinutes;
            if ($isWeekend || $isHoliday) {
                $weekendOtMinutes += $otMinutes;
            }
        }

        $otMultiplier = $company->overtime_multiplier ?? 1.50;
        $baseSalary = $user->staffSalary->base_salary ?? 0;
        $salaryType = $user->staffSalary->type ?? 'monthly';

        $hourlyRate = $salaryType === 'daily' ? ($baseSalary / 8) : ($baseSalary / $daysInMonth / 8);
        $otPay = round(($totalOtMinutes / 60) * $hourlyRate * $otMultiplier, 2);

        $deductions = (float) ($payment->deductions ?? 0);
        $bonuses = (float) ($payment->bonuses ?? 0);

        return view('payroll.payslip', compact(
            'payment', 'user', 'company', 'month', 'startDate', 'endDate', 'daysInMonth',
            'attendances', 'presentCount', 'absentCount', 'halfDayCount',
            'weekendDaysWorked', 'weekendOtMinutes', 'totalOtMinutes',
            'weekends', 'holidays',
            'otMultiplier', 'baseSalary', 'salaryType', 'hourlyRate', 'otPay',
            'deductions', 'bonuses'
        ));
    }

    public function deletePostedSalary($id) {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can delete posted salary.');
        }

        $payment = \App\Models\SalaryPayment::findOrFail($id);

        if ($payment->company_id != $user->company_id) {
            abort(403);
        }

        \Illuminate\Support\Facades\DB::transaction(function() use ($payment) {
            $transaction = \App\Models\Transaction::find($payment->transaction_id);
            if ($transaction) {
                $journalEntry = \App\Models\JournalEntry::find($transaction->journal_entry_id);
                if ($journalEntry) {
                    $journalEntry->items()->delete();
                    $journalEntry->delete();
                }
                $transaction->delete();
            }
            $payment->delete();
        });

        return back()->with('success', 'Posted salary entry reverted successfully.');
    }
}
