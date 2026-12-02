USE Helpdesk;

-- List all tickets with requester assignee and department names
SELECT t.id, req.full_name AS requester, d.name AS department, ass.full_name AS assignee, 
t.title, t.status, t.priority, t.created_at, t.updated_at
FROM tickets t
inner join departments d on t.department_id = d.id
inner join users req on t.requester_id = req.id
left join users ass on t.assignee_id = ass.id;

-- Analysis of tickets by status, priority and department
SELECT
    d.name as department_name,
    sum(case when t.status = 'open' then 1 else 0 end) as open,
    sum(case when t.status = 'in_progress' then 1 else 0 end) as in_progress,
    sum(case when t.status = 'resolved' then 1 else 0 end) as resolved,
    sum(case when t.status = 'closed' then 1 else 0 end) as closed,
    sum(case when t.priority = 'urgent' then 1 else 0 end) as urgent,
    sum(case when t.priority = 'high' then 1 else 0 end) as high,
    count(t.id) as total
FROM departments d
left join tickets t on d.id = t.department_id
GROUP BY d.id, d.name;

-- List 10 users Resolve/Close most Tickets
SELECT
    u.id AS user_id,
    u.full_name,
    d.name AS department_name,
    COUNT(DISTINCT th.ticket_id) AS total_tickets,
    SUM(CASE WHEN th.old_value = 'in_progress' AND th.new_value = 'resolved' THEN 1 ELSE 0 END) AS resolved,
    SUM(CASE WHEN th.old_value = 'resolved' AND th.new_value = 'closed' THEN 1 ELSE 0 END) AS closed
FROM users u
INNER JOIN ticket_histories th ON u.id = th.changed_by
LEFT JOIN departments d ON u.department_id = d.id
WHERE th.field_name = 'status'
  AND (
      (th.old_value = 'in_progress' AND th.new_value = 'resolved')
      OR (th.old_value = 'resolved' AND th.new_value = 'closed')
  )
GROUP BY u.id, u.full_name, d.name
ORDER BY total_tickets DESC, (resolved + closed) DESC
LIMIT 10;

-- Average time taken to resolve/close tickets
SELECT
    COUNT(*) AS total_completed_tickets,
    ROUND(AVG(TIMESTAMPDIFF(SECOND, h.start_time, h.end_time))/3600, 2) AS avg_hours
FROM tickets t
INNER JOIN (
    SELECT
        ticket_id,
        MIN(CASE WHEN field_name = 'status' AND new_value = 'in_progress' THEN changed_at END) AS start_time,
        COALESCE(
            MIN(CASE WHEN field_name = 'status' AND new_value = 'resolved' THEN changed_at END),
            MIN(CASE WHEN field_name = 'status' AND new_value = 'closed' THEN changed_at END)
        ) AS end_time
    FROM ticket_histories
    GROUP BY ticket_id
) h ON t.id = h.ticket_id
WHERE t.status IN ('resolved', 'closed')
  AND h.start_time IS NOT NULL
  AND h.end_time IS NOT NULL;