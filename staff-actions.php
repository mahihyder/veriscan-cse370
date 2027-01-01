<?php

switch ($action) {
    case 'delivery_save':
    case 'payment_save':
        $returnPage = '?page=orders';
        $orderId = positive_integer($_POST['order_id'] ?? null);
        if (!query($pdo, 'SELECT 1 FROM orders WHERE order_id = ?', [$orderId])->fetchColumn()) {
            throw new DomainException('This order is unavailable.');
        }
        $returnPage .= '&id=' . $orderId;
        if ($action === 'delivery_save') {
            $delivery = choice('delivery_status', DELIVERY_STATUSES);
            $tracking = input('tracking', 60, false);
            $name = input('delivery_name', 100, false);
            $phone = input('delivery_phone', 25, false);
            $courierId = null;
            if (($_POST['delivery_user_id'] ?? '') !== '') {
                $courierId = positive_integer($_POST['delivery_user_id']);
                $courier = query($pdo, 'SELECT user_id, name FROM users WHERE user_id = ? AND password_hash IS NOT NULL', [$courierId])->fetch();
                $owner = query($pdo, 'SELECT buyer_id FROM orders WHERE order_id = ?', [$orderId])->fetchColumn();
                if (!$courier || (int) $owner === $courierId) {
                    throw new DomainException('Choose a registered courier account different from the buyer.');
                }
                $name = $courier['name'];
            }
            if ($delivery !== 'Pending dispatch' && ($tracking === '' || $name === '' || $phone === '')) {
                throw new DomainException('Enter the tracking number and delivery contact before dispatching.');
            }
            $orderStatus = match ($delivery) {
                'In transit' => 'Processing',
                'Delivered' => 'Completed',
                default => 'Placed',
            };
            query($pdo, 'UPDATE orders SET delivery_status = ?, order_status = ?, tracking_number = ?,
                delivery_person_name = ?, delivery_person_phone = ?, delivery_user_id = ? WHERE order_id = ?',
                [$delivery, $orderStatus, $tracking ?: null, $name ?: null, $phone ?: null, $courierId, $orderId]);
            redirect_to($returnPage, 'Delivery information updated.');
        }

        $method = choice('payment_method', PAYMENT_METHODS);
        $status = choice('payment_status', PAYMENT_STATUSES);
        $reference = input('reference', 100, false);
        if ($status === 'Paid' && $reference === '') {
            throw new DomainException('Enter a demo transaction reference for a paid order.');
        }
        $pdo->beginTransaction();
        query($pdo, 'SELECT order_id FROM orders WHERE order_id = ? FOR UPDATE', [$orderId]);
        if (query($pdo, 'SELECT 1 FROM payment_attempts WHERE order_id = ? LIMIT 1', [$orderId])->fetchColumn()) {
            throw new DomainException('This order has a recorded demo payment. View its payment history for the saved result.');
        }
        query($pdo, 'UPDATE orders SET payment_method = ?, payment_status = ?, payment_reference = ?,
            payment_updated_at = CURRENT_TIMESTAMP WHERE order_id = ?', [$method, $status, $reference ?: null, $orderId]);
        $pdo->commit();
        redirect_to($returnPage, 'Payment record updated.');

    case 'inspection_save':
        $returnPage = '?page=inspections';
        $result = choice('result', INSPECTION_RESULTS);
        $authenticity = choice('authenticity', AUTHENTICITY_STATUSES);
        $remarks = input('remarks', 500, false);
        if (isset($_POST['inspection_id'])) {
            $inspectionId = positive_integer($_POST['inspection_id']);
            if (!query($pdo, 'SELECT 1 FROM inspections WHERE inspection_id = ?', [$inspectionId])->fetchColumn()) {
                throw new DomainException('This inspection is unavailable.');
            }
            query($pdo, 'UPDATE inspections SET result = ?, authenticity_status = ?, remarks = ? WHERE inspection_id = ?',
                [$result, $authenticity, $remarks, $inspectionId]);
            redirect_to($returnPage, 'Inspection updated.');
        }
        $productId = positive_integer($_POST['product_id'] ?? null);
        if (!query($pdo, 'SELECT 1 FROM products WHERE product_id = ?', [$productId])->fetchColumn()) {
            throw new DomainException('Choose an existing product.');
        }
        $demoStaffId = (int) $currentUser['staff_id'];
        query($pdo, 'INSERT INTO inspections (product_id, staff_id, inspection_date, result, authenticity_status, remarks)
            VALUES (?, ?, CURRENT_DATE, ?, ?, ?)', [$productId, $demoStaffId, $result, $authenticity, $remarks]);
        redirect_to($returnPage, 'Inspection recorded.');

    case 'staff_save':
        $returnPage = '?page=staff';
        $staffId = positive_integer($_POST['staff_id'] ?? null);
        $name = input('name', 100);
        $email = input('email', 254);
        $role = input('role', 80);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }
        if (!query($pdo, 'SELECT 1 FROM staff WHERE staff_id = ?', [$staffId])->fetchColumn()) {
            throw new DomainException('This staff member is unavailable.');
        }
        query($pdo, 'UPDATE staff SET name = ?, email = ?, role = ? WHERE staff_id = ?', [$name, $email, $role, $staffId]);
        redirect_to($returnPage, 'Staff information updated.');

    default:
        throw new DomainException('This action is unavailable in staff view.');
}
