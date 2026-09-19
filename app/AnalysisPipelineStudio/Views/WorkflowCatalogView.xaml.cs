using System.Windows;
using System.Windows.Controls;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class WorkflowCatalogView : UserControl
{
    public WorkflowCatalogView()
    {
        InitializeComponent();
    }

    /// <summary>Confirmation step warning about loss of the workflow's definition and run history (task 4.5) -- shown here rather than in the view model so the view model stays UI-framework-agnostic.</summary>
    private void OnDeleteClick(object sender, RoutedEventArgs e)
    {
        if (DataContext is not WorkflowCatalogViewModel vm || vm.Selected is null) return;

        var result = MessageBox.Show(
            $"Delete workflow '{vm.Selected.DisplayName}'? This removes its definition (stages, prompts, schema) permanently.",
            "Delete workflow", MessageBoxButton.YesNoCancel, MessageBoxImage.Warning);
        if (result == MessageBoxResult.Cancel || result != MessageBoxResult.Yes) return;

        var deleteHistoryToo = MessageBox.Show(
            "Also delete its run history (queue/state/checkpoints/outputs)? Choose No to keep the history in case you re-create this workflow later.",
            "Delete run history too?", MessageBoxButton.YesNo, MessageBoxImage.Question) == MessageBoxResult.Yes;

        vm.DeleteConfirmedCommand.Execute(deleteHistoryToo);
    }
}
