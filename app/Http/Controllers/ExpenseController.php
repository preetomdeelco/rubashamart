<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Artisan;
use Cache;
use Carbon\Carbon;
use CoreComponentRepository;
use DB;
use Exception;

class ExpenseController extends Controller
{
    /**
     * Show the admin dashboard.
     *
     * @return \Illuminate\Http\Response
     */

    public function expense(Request $request)
    {
        $query = DB::table('expense');

        // Check if the user has provided a date range
        if ($request->has('date') && !empty($request->date)) {
            // Split the date range into start and end dates
            $dates = explode(' to ', $request->date);
            if (count($dates) == 2) {
                // Parse the provided dates
                $startDate = Carbon::createFromFormat('d-m-Y', $dates[0])->startOfDay();
                $endDate = Carbon::createFromFormat('d-m-Y', $dates[1])->endOfDay();
            }
        } else {
            // Default to the current month if no date range is provided
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
        }

        // Apply the date range to the query
        $query->whereBetween('entry_date', [$startDate, $endDate]);

        $allExpenses = $query->get();

        $allCategories = DB::table('expense_category')->get();
        $allAccounts = DB::table('expence_accounts')->get();

        return view('backend.expense', [
            "allExpenses" => $allExpenses,
            "allCategories" => $allCategories,
            "allAccounts" => $allAccounts
        ]);
    }

    public function create_expense(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'expenseTitle' => 'required|string|max:255',
            'expenseCategory' => 'required|string|max:255',
            'expenseDate' => 'required|date',
            'expenseAmount' => 'required|numeric',
            'expenseAccount' => 'required|string|max:255',
            'note' => 'required|string',
        ]);

        // Get the logged-in user ID
        $userId = Auth::id();

        try {
            // Fetch the entry_by name from the users table using the logged-in user ID
            $entryBy = DB::table('users')->where('id', $userId)->value('name');
            $expensCategoryName = DB::table('expense_category')->where('id', $request->input('expenseCategory'))->value('title');
            // Insert the new expense record into the expense table
            DB::table('expense')->insert([
                'expense_category' => $expensCategoryName,
                'expense_category_id' => $request->input('expenseCategory'),
                'entry_date' => $request->input('expenseDate'),
                'title' => $request->input('expenseTitle'),
                'note' => $request->input('note'),
                'amount' => $request->input('expenseAmount'),
                'expenseAccount' => $request->input('expenseAccount'),
                'entry_by' => $entryBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Expense created successfully.');
        } catch (Exception $e) {
            //     // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to create expense.');
        }
    }

    public function create_account(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'accountTitle' => 'required|string|max:255',
        ]);

        // Get the logged-in user ID
        $userId = Auth::id();

        // Get today's date formatted as "YYYY-MM-DD"
        $createdDate = now()->format('Y-m-d');

        try {
            // Fetch the entry_by name from the users table using the logged-in user ID
            $entryByName = DB::table('users')->where('id', $userId)->value('name');

            // Insert the new account record into the expence_accounts table
            DB::table('expence_accounts')->insert([
                'accountTitle' => $request->input('accountTitle'),
                'createdDate' => $createdDate,
                'entry_by' => $userId,
                'createdByName' => $entryByName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Redirect to the account listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Account created successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to create account.');
        }
    }

    public function delete_expense_account($id)
    {
        try {
            // Delete the expense with the specified ID from the 'expence_accounts' table
            DB::table('expence_accounts')->where('id', $id)->delete();
            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Account deleted successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to delete account.');
        }
    }


    public function edit_account(Request $request)
    {
        $request->validate([
            'accountId' => 'required|integer',
            'accountTitle' => 'required|string|max:255',
        ]);

        try {
            // Update the category with the new title
            DB::table('expence_accounts')
                ->where('id', $request->input('accountId'))
                ->update([
                    'accountTitle' => $request->input('accountTitle'),
                    'updated_at' => now()
                ]);

            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Account updated successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to update account.');
        }
    }

    public function edit_expense(Request $request)
    {
        // Fetch the expense details based on the $id
        $expense = DB::table('expense')->where('id', $request->id)->first();
        $expense_category = DB::table('expense_category')->get();
        $allAccounts = DB::table('expence_accounts')->get();

        return view('backend.expense_edit', [
            'expense' => $expense,
            'expense_category' => $expense_category,
            'allAccounts' => $allAccounts
        ]);
    }

    public function update_expense(Request $request)
    {
        // Validate incoming request
        $request->validate([
            'expenseTitle' => 'required|string|max:255',
            'expenseCategory' => 'required|exists:categories,id', // Adjust validation rules as per your needs
            'expenseDate' => 'required|date',
            'expenseAmount' => 'required|numeric',
            'expenseAccount' => 'required|string',
            'note' => 'nullable|string',
        ]);

        // Update the expense record using DB facade
        DB::table('expense')
            ->where('id', $request->id)
            ->update([
                'title' => $request->expenseTitle,
                'expense_category_id' => $request->expenseCategory,
                'entry_date' => $request->expenseDate,
                'amount' => $request->expenseAmount,
                'expenseAccount' => $request->expenseAccount,
                'note' => $request->note,
            ]);

        // Redirect back with success message
        return redirect()->route('admin.expense')->with('success', 'Expense updated successfully.');
    }

    public function delete_expense(Request $request, $id)
    {
        try {
            // Delete the expense with the specified ID from the 'expense' table
            DB::table('expense')->where('id', $id)->delete();
            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Expense deleted successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to delete expense.');
        }
    }

    public function create_expense_category(Request $request)
    {
        $request->validate([
            'categoryTitle' => 'required|string|max:100',
        ]);
        $userId = Auth::id();
        try {
            $entryBy = DB::table('users')->where('id', $userId)->value('name');
            // Insert the new expense record into the expense table
            DB::table('expense_category')->insert([
                'title' => $request->input('categoryTitle'),
                'created_by' => $entryBy,
                'entry_date' => Carbon::today(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Category created successfully.');
        } catch (Exception $e) {
            //     // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to create category.');
        }
    }

    public function edit_expense_category(Request $request)
    {
        $request->validate([
            'categoryId' => 'required|integer',
            'categoryTitle' => 'required|string|max:255',
        ]);

        try {
            // Update the category with the new title
            DB::table('expense_category')
                ->where('id', $request->input('categoryId'))
                ->update(['title' => $request->input('categoryTitle'), 'updated_at' => now()]);

            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Category updated successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to update category.');
        }
    }


    public function delete_expense_category(Request $request, $id)
    {
        try {
            // Check if any expense is associated with the category to be deleted
            $associatedExpenses = DB::table('expense')->where('expense_category_id', $id)->exists();

            if ($associatedExpenses) {
                // If there are associated expenses, redirect back with an error message
                return redirect()->route('admin.expense')->with('error', 'Cannot delete category. It is associated with one or more expenses.');
            }

            // If no associated expenses, proceed with deleting the category
            DB::table('expense_category')->where('id', $id)->delete();

            // Redirect to the expense listing page with a success message
            return redirect()->route('admin.expense')->with('success', 'Category deleted successfully.');
        } catch (Exception $e) {
            // Redirect back with an error message
            return redirect()->route('admin.expense')->with('error', 'Failed to delete category.');
        }
    }
}
