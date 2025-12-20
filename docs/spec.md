# Development Specification: php-coupling (PoC)

## 1. Project Overview
Rustの結合分析ツール `cargo-coupling` を参考に、PHPプロジェクトの設計品質を可視化するツールを開発する。
単なる依存関係の表示ではなく、**「結合強度 (Strength)」「距離 (Distance)」「変更頻度 (Volatility)」**の3つの次元から、リファクタリングが必要な箇所を特定する。

*   **Target:** PHP 7.4+（Typed Properties対応）
*   **Key Insight:** 「抽象クラス (abstract class) への依存は強い結合である」という前提に基づき、インターフェース (interface) と明確に区別してスコアリングする。

## 2. Core Metrics Definition

### A. Integration Strength (結合強度)
依存先の型に応じて以下のスコアを割り当てる。

| Strength | Level | Criteria (PHP Implementation) |
| :--- | :--- | :--- |
| **1: Contract** | Weak | `implements Interface`, Type hinting to interface |
| **2: Model** | Medium-Weak | Depends on DTOs, `readonly` classes (Simple data structures) |
| **3: Structural** | Medium | `use Trait` |
| **4: High-Risk** | Strong | `extends AbstractClass` (Implementation inheritance) |
| **5: Functional** | Very Strong | `extends ConcreteClass`, `new ClassName()`, Static method calls |

### B. Distance (距離)
Namespaceを配列に分割し、共通の親を持たない階層の深さで算出する。
`Distance = (count(A) + count(B)) - 2 * count(common_prefix)`

*   例: `App\Domain\User` と `App\Infrastructure\DB` → 距離 3

### C. Volatility (変更頻度)
Gitの履歴から過去X日間のコミット回数を取得する。

## 3. System Architecture (Implementation Steps)

### Phase 1: Pre-scanning (Index Building)
プロジェクト内の全 `.php` ファイルを走査し、クラス名 (FQCN) とその種類 (interface, abstract class, class) のマッピングテーブルを作成する。
*   `abstract class` を判別するために `Node\Stmt\Class_::isAbstract()` を使用。

### Phase 2: Dependency Extraction
`nikic/php-parser` を使用し、以下のノードから依存先を抽出する。
*   **Inheritance:** `extends`, `implements`
*   **Traits:** `use TraitName`
*   **Typed Properties:** `public ClassName $prop;` (PHP 7.4)
*   **Method Signature:** `public function method(ClassName $p): ReturnType`
*   **Allocations:** `new ClassName()`

### Phase 3: Scoring & Reporting
抽出した依存関係に Distance と Strength を適用し、以下の条件に当てはまるものを「警告」として出力する。

*   **Danger Pattern:** Strength >= 4 (Abstract/Concrete) かつ Distance >= 2 (Far)
*   **Ideal Pattern:** Strength = 1 (Contract) であれば Distance が遠くても低リスク

## 4. Required Tech Stack
*   **PHP:** 7.4 or 8.x
*   **Libraries:** `nikic/php-parser`: ^4.15 (or ^5.0 depending on compatibility)
*   **Command:** `git` (Volatility計算用)

## 5. Sample Task for Gemini CLI
以下のプロンプトから開始してください：

> Task:
> 添付の仕様書に基づき、PHP 7.4対応の結合分析ツール php-coupling のプロトタイプを作成してください。
> まずは nikic/php-parser を使い、指定したディレクトリ内のファイルを解析して「どのクラスがどのクラスを extends/implements しているか」を抽出する DependencyCollector クラスを実装してください。
> 特に extends 先が abstract class であるかどうかを識別できる仕組みを考慮してください。
