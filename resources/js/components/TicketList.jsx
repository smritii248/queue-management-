/** A list of tickets. Pass onSkip to show a Skip button on each row. */
export default function TicketList({ tickets, onSkip }) {
    if (tickets.length === 0) {
        return (
            <ul className="ticket-list">
                <li className="muted">None</li>
            </ul>
        );
    }

    return (
        <ul className="ticket-list">
            {tickets.map((t) => (
                <li key={t.id}>
                    <span>
                        #{t.number} {t.customer_name}
                    </span>
                    {onSkip && (
                        <button type="button" className="danger" onClick={() => onSkip(t)}>
                            Skip
                        </button>
                    )}
                </li>
            ))}
        </ul>
    );
}
