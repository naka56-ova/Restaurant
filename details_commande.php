<?php
session_start();
if (!isset($_SESSION['user'])) { http_response_code(403); exit; }
include 'conBD.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo '<p class="text-muted">ID invalide.</p>'; exit; }

$cmd = $pdo->prepare("SELECT c.*, t.numero as num_table, u.nom, u.prenom
    FROM commande c
    LEFT JOIN table_restaurant t ON c.id_table = t.id_table
    LEFT JOIN utilisateur u ON c.id_serveur = u.id_user
    WHERE c.id_commande = ?");
$cmd->execute([$id]);
$c = $cmd->fetch();

if (!$c) { echo '<p class="text-muted">Commande introuvable.</p>'; exit; }

$lignes = $pdo->prepare("SELECT lc.*, p.nom_plat FROM ligne_commande lc LEFT JOIN plat p ON lc.id_plat = p.id_plat WHERE lc.id_commande = ?");
$lignes->execute([$id]);
$lignes = $lignes->fetchAll();

$paiement = $pdo->prepare("SELECT * FROM paiement WHERE id_commande = ? ORDER BY date_paiement DESC LIMIT 1");
$paiement->execute([$id]);
$pay = $paiement->fetch();
?>
<div style="display:flex; justify-content: space-between; align-items: center; margin-bottom:16px;">
  <div style="display:flex;gap:24px;flex-wrap:wrap;">
    <div><span class="text-muted fs-12">TABLE</span><br><strong>Table <?= $c['num_table'] ?></strong></div>
    <div><span class="text-muted fs-12">SERVEUR</span><br><strong><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></strong></div>
    <div><span class="text-muted fs-12">DATE</span><br><strong><?= date('d/m/Y H:i', strtotime($c['date_commande'])) ?></strong></div>
    <div><span class="text-muted fs-12">STATUT</span><br>
      <?php
        $b = ['en cours'=>'badge-warning','servie'=>'badge-info','payee'=>'badge-success','annulee'=>'badge-danger'];
        echo '<span class="badge '.($b[$c['statut']]??'badge-muted').'">'.ucfirst($c['statut']).'</span>';
      ?>
    </div>
  </div>
  <a href="imprimer_recu.php?id=<?= $id ?>" target="_blank" style="background:var(--bg-card); border:1px solid var(--border); color:var(--text); padding:8px 12px; border-radius:6px; text-decoration:none; font-size:12px; display:flex; align-items:center; gap:8px;">
    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-10 0v5h8v-5m-8-5h8"></path></svg>
    Imprimer
  </a>
</div>

<table style="width:100%;border-collapse:collapse;font-size:13px;">
  <thead>
    <tr>
      <th style="text-align:left;padding:8px 0;border-bottom:1px solid var(--border);color:var(--text-dim);font-size:11px;letter-spacing:1px;">PLAT</th>
      <th style="text-align:center;padding:8px;border-bottom:1px solid var(--border);color:var(--text-dim);font-size:11px;">QTÉ</th>
      <th style="text-align:right;padding:8px 0;border-bottom:1px solid var(--border);color:var(--text-dim);font-size:11px;">TOTAL</th>
    </tr>
  </thead>
  <tbody>
    <?php $total = 0; foreach ($lignes as $l): $total += $l['prix_total']; ?>
    <tr>
      <td style="padding:10px 0;"><?= htmlspecialchars($l['nom_plat']) ?></td>
      <td style="text-align:center;color:var(--text-muted);">×<?= $l['quantite'] ?></td>
      <td style="text-align:right;font-weight:600;color:var(--gold);"><?= number_format($l['prix_total'], 0, ',', ' ') ?> XOF</td>
    </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="2" style="padding:12px 0 0;font-weight:700;font-size:15px;">TOTAL</td>
      <td style="text-align:right;padding:12px 0 0;font-weight:700;font-size:17px;color:var(--gold);"><?= number_format($total, 0, ',', ' ') ?> XOF</td>
    </tr>
  </tfoot>
</table>

<?php if ($pay): ?>
<div style="margin-top:16px;padding:12px;background:rgba(39,174,96,0.1);border:1px solid rgba(39,174,96,0.3);border-radius:8px;">
  <span style="color:#2ecc71;font-size:13px;">✓ Payé le <?= date('d/m/Y à H:i', strtotime($pay['date_paiement'])) ?> — <?= $pay['mode_paiement'] ?></span>
</div>
<?php endif; ?>