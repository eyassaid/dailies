<?php

namespace App\Enums;

/**
 * Fixed set of spending categories. The frontend translates each value.
 */
enum ExpenseCategory: string
{
    case Food = 'food';
    case Groceries = 'groceries';
    case Transport = 'transport';
    case Housing = 'housing';
    case Utilities = 'utilities';
    case Health = 'health';
    case Shopping = 'shopping';
    case Entertainment = 'entertainment';
    case Education = 'education';
    case Other = 'other';
}
