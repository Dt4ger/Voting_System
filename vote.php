<?php
require_once __DIR__ . '/config.php';
require_role('voter');

$election_id = (int) ($_GET['election_id'] ?? 0);
if ($election_id <= 0) {
    header('Location: voter_dashboard.php');
    exit;
}

$user_id = current_user()['id'];

// Check if already voted
$stmt = $mysqli->prepare("SELECT id, receipt_hash FROM votes WHERE user_id = ? AND election_id = ? LIMIT 1");
$stmt->bind_param('ii', $user_id, $election_id);
$stmt->execute();
$existing_vote = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($existing_vote) {
    header('Location: receipt.php?hash=' . urlencode($existing_vote['receipt_hash']));
    exit;
}

// Fetch election
$stmt = $mysqli->prepare("SELECT * FROM elections WHERE id = ? AND is_active = 1 AND start_time <= NOW() AND end_time >= NOW()");
$stmt->bind_param('i', $election_id);
$stmt->execute();
$election = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$election) {
    header('Location: voter_dashboard.php');
    exit;
}

// Fetch positions
$pos_stmt = $mysqli->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY sort_order ASC, name ASC");
$pos_stmt->bind_param('i', $election_id);
$pos_stmt->execute();
$positions = $pos_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pos_stmt->close();

// Fetch candidates grouped by position
$cand_stmt = $mysqli->prepare("SELECT * FROM candidates WHERE election_id = ? ORDER BY name ASC");
$cand_stmt->bind_param('i', $election_id);
$cand_stmt->execute();
$all_candidates = $cand_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cand_stmt->close();

$candidates_by_position = [];
foreach ($all_candidates as $c) {
    $candidates_by_position[$c['position_id']][] = $c;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $votes_to_cast = [];
    $validation_error = false;

    // Validate submissions against max_votes
    foreach ($positions as $pos) {
        $pos_id = $pos['id'];
        $submitted_for_pos = $_POST['position_' . $pos_id] ?? [];
        
        // Normalize to array if radio button was used
        if (!is_array($submitted_for_pos)) {
            $submitted_for_pos = [$submitted_for_pos];
        }

        if (count($submitted_for_pos) > $pos['max_votes']) {
            $error = "You selected more candidates than allowed for position: " . $pos['name'];
            $validation_error = true;
            break;
        }
        
        foreach ($submitted_for_pos as $c_id) {
            $c_id = (int)$c_id;
            if ($c_id > 0) {
                // Ensure candidate actually belongs to this position
                $isValid = false;
                foreach ($candidates_by_position[$pos_id] ?? [] as $cand) {
                    if ($cand['id'] === $c_id) {
                        $isValid = true;
                        break;
                    }
                }
                if ($isValid) {
                    $votes_to_cast[] = ['position_id' => $pos_id, 'candidate_id' => $c_id];
                }
            }
        }
    }

    if (!$validation_error && empty($votes_to_cast)) {
        $error = "You must select at least one candidate on the ballot.";
        $validation_error = true;
    }

    if (!$validation_error) {
        // Generate a cryptographically strong receipt hash for this entire ballot submission
        $receipt_data = $user_id . '-' . $election_id . '-' . bin2hex(random_bytes(16)) . '-' . time();
        $receipt_hash = hash('sha256', $receipt_data);

        $mysqli->begin_transaction();
        try {
            $insert_stmt = $mysqli->prepare("INSERT INTO votes (user_id, election_id, position_id, candidate_id, receipt_hash) VALUES (?,?,?,?,?)");
            foreach ($votes_to_cast as $vote) {
                $insert_stmt->bind_param('iiiis', $user_id, $election_id, $vote['position_id'], $vote['candidate_id'], $receipt_hash);
                $insert_stmt->execute();
            }
            $insert_stmt->close();
            
            log_activity('VOTE_CAST', "User ID $user_id cast ballot in Election ID $election_id. Receipt: $receipt_hash");
            $mysqli->commit();
            
            header('Location: receipt.php?hash=' . urlencode($receipt_hash));
            exit;
        } catch (Exception $e) {
            $mysqli->rollback();
            $error = 'An error occurred while casting your vote. Please try again.';
        }
    }
}

$page_title = 'Cast Your Vote';
include 'header.php';
?>

<div class="max-w-5xl mx-auto space-y-8">
    <div class="flex items-center gap-5">
        <a href="voter_dashboard.php"
            class="h-10 w-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 hover:text-blue-600 hover:border-blue-100 transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6" />
            </svg>
        </a>
        <div>
            <h3 class="text-2xl font-black text-slate-800 tracking-tight"><?php echo h($election['title']); ?></h3>
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-0.5">Official Ballot</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-red-50 border border-red-100 text-red-600 font-bold text-center text-sm">
            <?php echo h($error); ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-10" id="ballotForm">
        <?php if (empty($positions)): ?>
            <div class="p-12 text-center bg-white rounded-3xl border border-slate-200">
                <p class="text-slate-500 font-bold">This election is not properly configured (no voting positions found).</p>
            </div>
        <?php else: ?>
            <?php foreach ($positions as $pos): ?>
                <?php 
                $pos_id = $pos['id'];
                $cands = $candidates_by_position[$pos_id] ?? [];
                $inputType = $pos['max_votes'] === 1 ? 'radio' : 'checkbox';
                $inputName = $pos['max_votes'] === 1 ? "position_{$pos_id}" : "position_{$pos_id}[]";
                ?>
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden" data-max-votes="<?php echo $pos['max_votes']; ?>">
                    <div class="p-6 bg-slate-50/50 border-b border-slate-100">
                        <div class="flex justify-between items-end">
                            <div>
                                <h4 class="text-lg font-black text-slate-800 tracking-tight uppercase"><?php echo h($pos['name']); ?></h4>
                                <?php if ($pos['description']): ?>
                                    <p class="text-xs font-semibold text-slate-500 mt-1"><?php echo h($pos['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right shrink-0 ml-4">
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg text-[10px] font-black uppercase tracking-widest">
                                    Vote for up to <?php echo $pos['max_votes']; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($cands)): ?>
                            <p class="text-sm font-semibold text-slate-400 italic">No candidates running for this position.</p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                <?php foreach ($cands as $c): ?>
                                    <label class="relative block cursor-pointer group" onclick="handleSelect(this)">
                                        <input type="<?php echo $inputType; ?>" name="<?php echo $inputName; ?>" value="<?php echo $c['id']; ?>" class="sr-only position-checkbox" onchange="validateMaxVotes(this)">
                                        
                                        <!-- Card -->
                                        <div class="candidate-card p-5 rounded-3xl bg-white border-2 border-slate-100 shadow-sm transition-all duration-200 group-hover:border-blue-200 group-hover:bg-blue-50/30 min-h-[110px] flex items-center relative overflow-hidden">
                                            
                                            <!-- Selected shimmer background -->
                                            <div class="selected-bg absolute inset-0 bg-gradient-to-r from-blue-600/5 to-indigo-600/5 opacity-0 transition-opacity duration-200"></div>

                                            <div class="flex items-center gap-4 w-full relative">

                                                <!-- Avatar with checkmark overlay -->
                                                <div class="relative shrink-0">
                                                    <?php if (!empty($c['image_url'])): ?>
                                                        <div class="h-14 w-14 rounded-full bg-slate-200 overflow-hidden border-2 border-slate-200 shadow-sm transition-all duration-200 avatar-ring">
                                                            <img src="<?php echo h($c['image_url']); ?>" alt="Candidate" class="w-full h-full object-cover">
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="h-14 w-14 rounded-full bg-gradient-to-br from-orange-400 to-orange-500 flex items-center justify-center text-white font-black text-xl shadow-sm transition-all duration-200 avatar-ring">
                                                            <?php echo strtoupper(substr($c['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <!-- Checkmark badge (shown when selected) -->
                                                    <div class="check-badge absolute -bottom-1 -right-1 h-6 w-6 rounded-full bg-blue-600 border-2 border-white flex items-center justify-center opacity-0 scale-50 transition-all duration-200 shadow-md">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    </div>
                                                </div>

                                                <!-- Details -->
                                                <div class="flex-grow min-w-0">
                                                    <h4 class="candidate-name text-sm font-black text-slate-800 tracking-tight leading-tight mb-0.5 transition-colors duration-200">
                                                        <?php echo h($c['name']); ?>
                                                    </h4>
                                                    <p class="text-[10px] font-semibold text-slate-400 line-clamp-2 leading-relaxed">
                                                        <?php echo h($c['manifesto']); ?>
                                                    </p>
                                                </div>

                                                <!-- Selected pill (right side) -->
                                                <div class="selected-pill flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-600 text-white text-[9px] font-black uppercase tracking-widest shrink-0 opacity-0 scale-75 transition-all duration-200">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                    Picked
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="pt-8 pb-12 text-center space-y-6 border-t border-slate-200">
            <div
                class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-50 text-blue-600 text-[9px] font-black uppercase tracking-widest">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                Action final & non-reversible
            </div>

            <button type="submit"
                class="w-full max-w-md mx-auto block py-5 rounded-3xl bg-blue-600 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-200 hover:bg-blue-700 hover:scale-[1.02] active:scale-95 transition-all">
                Review & Submit Ballot
            </button>
        </div>
    </form>
</div>

<script>
function applySelectedStyle(label, selected) {
    const card      = label.querySelector('.candidate-card');
    const shimmer   = label.querySelector('.selected-bg');
    const badge     = label.querySelector('.check-badge');
    const pill      = label.querySelector('.selected-pill');
    const name      = label.querySelector('.candidate-name');
    const avatarRing = label.querySelector('.avatar-ring');

    if (selected) {
        card.classList.add('border-blue-500', 'shadow-xl', 'shadow-blue-100');
        card.classList.remove('border-slate-100');
        shimmer.classList.remove('opacity-0');
        shimmer.classList.add('opacity-100');
        badge.classList.remove('opacity-0', 'scale-50');
        badge.classList.add('opacity-100', 'scale-100');
        pill.classList.remove('opacity-0', 'scale-75');
        pill.classList.add('opacity-100', 'scale-100');
        name.classList.add('text-blue-700');
        name.classList.remove('text-slate-800');
        if (avatarRing) {
            avatarRing.classList.add('border-blue-400');
            avatarRing.classList.remove('border-slate-200');
        }
    } else {
        card.classList.remove('border-blue-500', 'shadow-xl', 'shadow-blue-100');
        card.classList.add('border-slate-100');
        shimmer.classList.add('opacity-0');
        shimmer.classList.remove('opacity-100');
        badge.classList.add('opacity-0', 'scale-50');
        badge.classList.remove('opacity-100', 'scale-100');
        pill.classList.add('opacity-0', 'scale-75');
        pill.classList.remove('opacity-100', 'scale-100');
        name.classList.remove('text-blue-700');
        name.classList.add('text-slate-800');
        if (avatarRing) {
            avatarRing.classList.remove('border-blue-400');
            avatarRing.classList.add('border-slate-200');
        }
    }
}

function handleSelect(label) {
    const input = label.querySelector('input');
    // For radio buttons — deselect siblings first
    if (input.type === 'radio') {
        const container = label.closest('[data-max-votes]');
        container.querySelectorAll('label').forEach(sib => {
            const sibInput = sib.querySelector('input');
            if (sibInput && sibInput !== input) applySelectedStyle(sib, false);
        });
    }
    // Delay to let the browser update checked state first
    setTimeout(() => applySelectedStyle(label, input.checked), 0);
}

function validateMaxVotes(element) {
    if (element.type !== 'checkbox') return;
    const container = element.closest('[data-max-votes]');
    const maxVotes  = parseInt(container.getAttribute('data-max-votes'), 10);
    const checked   = container.querySelectorAll('input[type="checkbox"]:checked');
    if (checked.length > maxVotes) {
        element.checked = false;
        applySelectedStyle(element.closest('label'), false);
        alert(`You can only select up to ${maxVotes} candidate(s) for this position.`);
    }
}
</script>

<?php include 'footer.php'; ?>