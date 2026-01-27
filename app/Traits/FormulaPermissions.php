<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait FormulaPermissions
{
    /**
     * Check if user can view formulas based on status
     */
    protected function canViewFormulaStatus($status = null)
    {
        $user = Auth::user();
        
        // Super Admin has all access
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        
        // Check for general view permission first
        if (!$user->can('view formulas')) {
            return false;
        }
        
        // If no specific status, check for all status permission
        if ($status === null) {
            return $user->can('view formulas all status');
        }
        
        // Check specific status permissions
        switch ($status) {
            case 'draft':
                return $user->can('view formulas draft') || $user->can('view formulas all status');
            case 'checking':
                return $user->can('view formulas checking') || $user->can('view formulas all status');
            case 'release':
                return $user->can('view formulas release') || $user->can('view formulas all status');
            default:
                return $user->can('view formulas all status');
        }
    }
    
    /**
     * Check if user can edit formulas based on status
     */
    protected function canEditFormulaStatus($status)
    {
        $user = Auth::user();
        
        // Super Admin has all access
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        
        // Check for general edit permission first
        if (!$user->can('edit formulas')) {
            return false;
        }
        
        // Release status cannot be edited by anyone
        if ($status === 'release') {
            return false;
        }
        
        // Check specific status edit permissions
        switch ($status) {
            case 'draft':
                return $user->can('edit formulas draft');
            case 'checking':
                return $user->can('edit formulas checking');
            default:
                return false;
        }
    }
    
    /**
     * Check if user can change formula status
     */
    protected function canChangeFormulaStatus($fromStatus, $toStatus)
    {
        $user = Auth::user();
        
        // Super Admin has all access
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        
        // Check specific status change permissions
        if ($fromStatus === 'draft' && $toStatus === 'checking') {
            return $user->can('change status draft to checking');
        }
        
        if ($fromStatus === 'checking' && $toStatus === 'release') {
            return $user->can('change status checking to release');
        }
        
        return false;
    }
    
    /**
     * Check if user can delete formula based on status
     */
    protected function canDeleteFormulaStatus($status)
    {
        $user = Auth::user();
        
        // Super Admin has all access
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        
        // Only draft formulas can be deleted
        if ($status === 'draft') {
            return $user->can('delete formulas draft');
        }
        
        return false;
    }
    
    /**
     * Get allowed statuses for viewing based on user permissions
     */
    protected function getAllowedViewStatuses()
    {
        $user = Auth::user();
        $allowedStatuses = [];
        
        // Super Admin can see all
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return ['draft', 'checking', 'release'];
        }
        
        // Check each status permission
        if ($user->can('view formulas all status')) {
            return ['draft', 'checking', 'release'];
        }
        
        if ($user->can('view formulas draft')) {
            $allowedStatuses[] = 'draft';
        }
        
        if ($user->can('view formulas checking')) {
            $allowedStatuses[] = 'checking';
        }
        
        if ($user->can('view formulas release')) {
            $allowedStatuses[] = 'release';
        }
        
        return $allowedStatuses;
    }
}