<?php
function getCurrentDateTime() {
    return date('Y-m-d H:i:s');
}

function formatDateTime($datetime) {
    return date('Y-m-d H:i:s', strtotime($datetime));
}

function formatDate($date) {
    return date('Y-m-d', strtotime($date));
}

function getCurrentUser() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest';
}

function isOverdue($dueDate) {
    return strtotime($dueDate) < time();
}

function getStatusBadge($dueDate) {
    if (isOverdue($dueDate)) {
        return '<span class="badge bg-danger">Overdue</span>';
    }
    return '<span class="badge bg-success">Active</span>';
}

function getEffectiveBadge($effective) {
    switch ($effective) {
        case 'yes':
            return '<span class="badge bg-success">Yes</span>';
        case 'no':
            return '<span class="badge bg-danger">No</span>';
        default:
            return '<span class="badge bg-secondary">Not Set</span>';
    }
}

