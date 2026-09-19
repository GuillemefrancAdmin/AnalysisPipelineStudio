using System.ComponentModel;
using System.Windows;
using System.Windows.Controls;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class OutputBrowserView : UserControl
{
    public OutputBrowserView()
    {
        InitializeComponent();
        DataContextChanged += (_, e) =>
        {
            if (e.OldValue is INotifyPropertyChanged oldVm) oldVm.PropertyChanged -= OnViewModelPropertyChanged;
            if (e.NewValue is INotifyPropertyChanged newVm) newVm.PropertyChanged += OnViewModelPropertyChanged;
        };
    }

    private void OnViewModelPropertyChanged(object? sender, PropertyChangedEventArgs e)
    {
        if (e.PropertyName == nameof(OutputBrowserViewModel.PreviewHtml) && DataContext is OutputBrowserViewModel vm)
            MarkdownBrowser.NavigateToString(string.IsNullOrEmpty(vm.PreviewHtml) ? "<html></html>" : vm.PreviewHtml);
    }

    private void OnTreeSelectionChanged(object sender, RoutedPropertyChangedEventArgs<object> e)
    {
        if (DataContext is OutputBrowserViewModel vm && e.NewValue is OutputNode node) vm.SelectedNode = node;
    }

    private void OnSearchResultClicked(object sender, System.Windows.Input.MouseButtonEventArgs e)
    {
        if (sender is not FrameworkElement { DataContext: OutputNode node } || DataContext is not OutputBrowserViewModel vm) return;
        vm.SelectedNode = node;
    }
}
